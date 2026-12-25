/*
 * Holds the kit to Alpine's CSP-safe build (Livewire's `csp_safe`, for pages whose Content-Security-Policy has no
 * 'unsafe-eval'). That build evaluates only what its own parser reads, refuses globals, blocked DOM methods
 * (setAttribute, appendChild, ...) and property assignments on DOM objects. This script parses every Alpine
 * expression with that same parser, copied at run time out of Livewire's livewire.csp.js:
 *
 *   - in the kit's Blade sources (resources/views), with Blade echoes and @uiJs() read as a literal, and
 *   - in rendered HTML files given as arguments (CspSafeAlpineTest renders every docs example into a folder).
 *
 *   node scripts/csp-check.mjs                         # the views only
 *   node scripts/csp-check.mjs /tmp/rendered/*.html    # the views and those pages
 *   LIVEWIRE_CSP=/path/to/livewire.csp.js node scripts/csp-check.mjs
 *
 * Exits 1 and lists each expression the build cannot run. The fix is a call: move the code into a named
 * Alpine component or magic in resources/js/csp.js (or the component's own module).
 */
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const bundle = process.env.LIVEWIRE_CSP ?? path.join(root, 'vendor/livewire/livewire/dist/livewire.csp.js');
if (! fs.existsSync(bundle)) {
    console.error(`No ${bundle}: run composer install first (or set LIVEWIRE_CSP).`);
    process.exit(2);
}

const source = fs.readFileSync(bundle, 'utf8');
const start = source.indexOf('var Token = class');
const end = source.indexOf('var Evaluator = class');
if (start < 0 || end < start) {
    console.error(`Could not find Alpine's CSP parser in ${bundle}.`);
    process.exit(2);
}
const { Tokenizer, Parser } = new Function(`${source.slice(start, end)}\nreturn { Tokenizer, Parser };`)();

const GLOBALS = /(^|[^.\w$])(window|document|globalThis|self|JSON|Math|Date|Number|String|Array|Object|Event|CustomEvent|KeyboardEvent|setTimeout|setInterval|clearTimeout|requestAnimationFrame|navigator|localStorage|sessionStorage|console|location|history|parseInt|parseFloat|isNaN|Promise|Intl|URL|encodeURIComponent|decodeURIComponent|Alpine|Livewire)\b/;
const BLOCKED = new Set(['constructor', 'prototype', '__proto__', '__defineGetter__', '__defineSetter__', 'insertAdjacentHTML', 'insertAdjacentElement', 'insertAdjacentText', 'setAttribute', 'setAttributeNS', 'setAttributeNode', 'setAttributeNodeNS', 'createElement', 'createElementNS', 'createDocumentFragment', 'createContextualFragment', 'appendChild', 'insertBefore', 'replaceChild']);
const DOM_ROOTS = /^\$(el|refs|root|event)$/;

function rootName(node) {
    while (node && node.type === 'MemberExpression') node = node.object;
    return node && node.type === 'Identifier' ? node.name : null;
}

function inspect(node, issues) {
    if (! node || typeof node !== 'object') return;
    if (Array.isArray(node)) {
        node.forEach((child) => inspect(child, issues));
        return;
    }
    if (node.type === 'MemberExpression' && ! node.computed && BLOCKED.has(node.property?.name)) issues.push(`blocked method ${node.property.name}`);
    const target = node.type === 'AssignmentExpression' ? node.left : node.type === 'UpdateExpression' ? node.argument : null;
    if (target?.type === 'MemberExpression' && DOM_ROOTS.test(rootName(target) ?? '')) issues.push('assigns a DOM property');
    for (const key of Object.keys(node)) if (key !== 'type') inspect(node[key], issues);
}

export function check(expression) {
    let ast;
    try {
        ast = new Parser(new Tokenizer(expression).tokenize()).parse();
    } catch (error) {
        return error.message;
    }
    const issues = [];
    inspect(ast, issues);
    if (issues.length) return issues[0];
    const global = expression.replace(/'(?:\\.|[^'\\])*'|"(?:\\.|[^"\\])*"/g, '""').match(GLOBALS);
    return global ? `global ${global[2]}` : null;
}

const DIRECTIVE = String.raw`x-(?:data|init|show|text|html|model[\w.-]*|bind:[\w.:-]+|on:[\w.:-]+|effect|if|for|modelable|id)|@[a-z][\w.:-]*|:[a-z][\w.:-]*`;
const ATTR = new RegExp(String.raw`\s(${DIRECTIVE})\s*=\s*(?:"([^"]*)"|'([^']*)')`, 'g');
const BLADE_WORDS = /^@(if|else|elseif|endif|foreach|endforeach|for|endfor|unless|endunless|class|style|isset|endisset|props|php|endphp|uiJs|js|disabled|checked|selected|readonly|required)\b/;

function expressionOf(name, value) {
    if (BLADE_WORDS.test(name)) return null;
    let expression = value;
    if (name === 'x-for') expression = expression.replace(/^\s*\(?[\w\s,]+\)?\s+(in|of)\s+/, '');
    return expression.trim() === '' ? null : expression;
}

function decode(html) {
    return html.replace(/&quot;/g, '"').replace(/&#0?39;/g, "'").replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&amp;/g, '&');
}

/* Blade echoes and @uiJs()/@js() become `null`, so what remains is the Alpine around them. */
function withoutBlade(value) {
    let out = '';
    for (let i = 0; i < value.length;) {
        if (value.startsWith('@uiJs(', i) || value.startsWith('@js(', i)) {
            let j = value.indexOf('(', i) + 1;
            for (let depth = 1; j < value.length && depth; j++) depth += value[j] === '(' ? 1 : value[j] === ')' ? -1 : 0;
            out += 'null';
            i = j;
        } else if (value.startsWith('{{', i)) {
            out += 'null';
            i = value.indexOf('}}', i) + 2;
        } else if (value.startsWith('{!!', i)) {
            out += 'null';
            i = value.indexOf('!!}', i) + 3;
        } else {
            out += value[i++];
        }
    }
    return out;
}

function* bladeFiles(dir) {
    for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
        const file = path.join(dir, entry.name);
        if (entry.isDirectory()) yield* bladeFiles(file);
        else if (file.endsWith('.blade.php')) yield file;
    }
}

const HTML_TAG = /<(?!x-|\/|!--)([a-zA-Z][\w-]*)\b((?:[^>"']|"[^"]*"|'[^']*')*)>/gs;
const failures = [];

for (const file of bladeFiles(path.join(root, 'resources/views'))) {
    const blade = fs.readFileSync(file, 'utf8').replace(/\{\{--[\s\S]*?--\}\}/g, '').replace(/@php[\s\S]*?@endphp/g, '');
    for (const tag of blade.matchAll(HTML_TAG)) {
        for (const [, name, double, single] of tag[2].matchAll(ATTR)) {
            const expression = expressionOf(name, withoutBlade(double ?? single ?? ''));
            const problem = expression && expression.trim() !== 'null' ? check(expression) : null;
            if (problem) failures.push([path.relative(root, file), name, problem, expression]);
        }
    }
}

for (const file of process.argv.slice(2)) {
    for (const [, name, double, single] of fs.readFileSync(file, 'utf8').matchAll(ATTR)) {
        const expression = expressionOf(name, decode(double ?? single ?? ''));
        const problem = expression ? check(expression) : null;
        if (problem) failures.push([path.basename(file), name, problem, expression]);
    }
}

const seen = new Set();
for (const [where, name, problem, expression] of failures) {
    const line = `${where}  ${name}="${expression.replace(/\s+/g, ' ').trim().slice(0, 160)}"  (${problem})`;
    if (! seen.has(line)) console.log(line);
    seen.add(line);
}
console.log(seen.size ? `\n${seen.size} Alpine expression(s) the CSP-safe build cannot run.` : 'Every Alpine expression reads under the CSP-safe build.');
process.exit(seen.size ? 1 : 0);
