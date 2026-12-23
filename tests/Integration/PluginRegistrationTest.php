<?php

it('makes the filters available in Twig', function () {
    $markup = '{{ image|crop(50, 40)|grayscale }} {{ image|get_width }}';

    $output = app('twig.environment')->createTemplate($markup)->render(['image' => createImage('photo.jpg')]);

    expect($output)->toMatch('#/cache/photo-[0-9a-f]{32}\.jpg 200$#');
});
