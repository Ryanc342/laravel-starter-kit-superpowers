<?php

/*
 * The page sweep checks every shadcn component on a test-only gallery page.
 * That holds only while the gallery imports every file in components/ui.
 */

test('the component gallery renders every ui component', function () {
    $root = dirname(__DIR__, 2);
    $gallery = $root.'/resources/js/pages/template/component-gallery.tsx';

    $components = array_map(
        fn (string $file): string => basename($file, '.tsx'),
        glob($root.'/resources/js/components/ui/*.tsx') ?: [],
    );

    preg_match_all("~from '@/components/ui/([\w-]+)'~", is_file($gallery) ? (string) file_get_contents($gallery) : '', $matches);

    $missing = array_values(array_diff($components, $matches[1]));

    expect($missing)->toBe([], 'Add these components to resources/js/pages/template/component-gallery.tsx: '.implode(', ', $missing).'. The page sweep checks every ui component there.');
});
