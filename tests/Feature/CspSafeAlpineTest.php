<?php

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ViewErrorBag;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use TallUiKit\Support\Alpine;

/*
| Alpine's CSP-safe build (Livewire's csp_safe, for apps whose Content-Security-Policy has no 'unsafe-eval') evaluates
| only what its own parser reads. Every docs example is rendered and checked, with the kit's Blade sources, by
| scripts/csp-check.mjs, which parses each expression with the parser in Livewire's livewire.csp.js.
*/

it('prints values for Alpine as literals, never JSON.parse()', function () {
    expect(Alpine::literal(['a' => 1, 'b' => [true, null]]))->toBe('{"a":1,"b":[true,null]}')
        ->and(Alpine::literal("it's <b>"))->toBe('\'it\u0027s \u003Cb\u003E\'')
        ->and(Alpine::literal((object) []))->toBe('{}')
        ->and(Blade::render('<div x-data="f(@uiJs([\'a\' => \'x"y\']))"></div>'))->toBe('<div x-data="f({&quot;a&quot;:&quot;x\&quot;y&quot;})"></div>');
});

it('writes every Alpine expression so the CSP-safe build can run it', function () {
    $node = (new ExecutableFinder)->find('node');
    if ($node === null || ! is_file(kit_path('vendor/livewire/livewire/dist/livewire.csp.js'))) {
        $this->markTestSkipped('Needs node and Livewire in vendor/.');
    }

    $dir = sys_get_temp_dir().'/tall-ui-kit-csp-'.getmypid();
    @mkdir($dir, 0777, true);
    array_map('unlink', glob($dir.'/*.html') ?: []);

    $pages = ['toaster' => '<x-ui.toaster /><x-ui.toast title="Saved." />'];
    foreach ($pages as $name => $blade) {
        file_put_contents("{$dir}/{$name}.html", Blade::render($blade));
    }
    foreach (glob(kit_path('workbench/resources/views/docs/examples/*/*.blade.php')) as $file) {
        $name = basename(dirname($file)).'__'.basename($file, '.blade.php');
        file_put_contents("{$dir}/{$name}.html", view()->file($file, ['errors' => new ViewErrorBag])->render());
    }

    $process = new Process([$node, kit_path('scripts/csp-check.mjs'), ...glob($dir.'/*.html')]);
    $process->run();

    expect($process->getExitCode())->toBe(0, $process->getOutput().$process->getErrorOutput());
});

it('keeps the behaviour that moved out of the markup in csp.js', function () {
    expect(file_get_contents(dirname(__DIR__, 2).'/resources/js/csp.js'))
        ->toContain("button.setAttribute('aria-controls', this.\$refs.panel.id);")
        ->toContain('[role=radio]:not(:disabled)')
        ->toContain('[role=tab]:not(:disabled)')
        ->toContain('this.$persist(false).as(config.persistKey)')
        ->toContain('this.$persist(!! config.open).as(config.persistKey)')
        ->toContain('read(input) {');
});
