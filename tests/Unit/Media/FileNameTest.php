<?php

use App\Media\FileName;
use Illuminate\Http\UploadedFile;

it('turns a typed name into a lowercase, hyphenated file name with the given extension', function (string $name, string $extension, string $expected) {
    expect(FileName::build($name, $extension))->toBe($expected);
})->with([
    'spaces and capitals' => ['Team Workshop 2026', 'JPG', 'team-workshop-2026.jpg'],
    'typed extension is not doubled' => ['team-workshop.jpg', 'jpg', 'team-workshop.jpg'],
    'accents, symbols and underscores' => ['Café & Co_Logo', 'png', 'cafe-co-logo.png'],
    'path characters cannot leave the folder' => ['../../etc/passwd', 'png', 'etc-passwd.png'],
    'nothing usable left' => ['***', 'webp', 'file.webp'],
    'no extension' => ['Brand Guide', '', 'brand-guide'],
]);

it('caps the name at 100 characters before the extension', function () {
    expect(FileName::build(str_repeat('a', 150), 'png'))->toBe(str_repeat('a', 100).'.png');
});

it('takes the extension of an upload from its content, not from the name the browser sent', function (string $clientName, string $content, string $expected) {
    $path = tempnam(sys_get_temp_dir(), 'upload');
    file_put_contents($path, $content);

    $fileName = FileName::forUpload(new UploadedFile($path, $clientName, test: true));

    unlink($path);
    expect($fileName)->toBe($expected);
})->with([
    'wrong extension' => ['Team Photo.JPG', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='), 'team-photo.png'],
    'script name on a picture' => ['shell.php', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='), 'shell.png'],
    'script content with a picture name' => ['notes.png', '<?php echo 1;', 'notes.bin'],
]);
