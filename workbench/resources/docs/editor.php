<?php

return [
    'intro' => 'Writing with headings, lists and links, shown as it will look. Import `resources/js/editor.js` and install `trix`; the text comes back as HTML.',
    'keyboard' => [
        ['Ctrl or Cmd + B / I / K', 'Bold, italic, link.'],
        ['Tab', 'Into the toolbar (one stop), then into the text.'],
        ['Left / Right / Home / End', 'In the toolbar, moves between the tools.'],
        ['Escape', 'Closes the link box and goes back to the text.'],
    ],
    'a11y' => [
        'The text is a multi-line textbox named by the field\'s label, with `aria-invalid` and the hint or error linked.',
        'Each tool is a toggle button with a name and `aria-pressed`; its name shows on hover and focus.',
    ],
    'do' => [
        'Sanitise the value on the server before storing or printing it, and print it in `x-ui.prose`.',
        'Give it room: `height="lg"` and the full width, for anything longer than a few lines.',
    ],
    'dont' => [
        'Use it for a name, a title or one line: that is `x-ui.input`.',
        'Expect files or pictures: they are refused. Use `x-ui.file`.',
    ],
];
