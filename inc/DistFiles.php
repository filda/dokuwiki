<?php

namespace dokuwiki;

/**
 * The list of files an installation got from its distribution archive
 *
 * data/dist-files.sha256 holds the SHA-256 and path of every file that came with the
 * installed archive, in the format of sha256sum, after a comment line with the version.
 * An upgrade deletes only files from this list, so files added later (plugins, templates)
 * are never touched. data/ and conf/ are not listed: their content belongs to the wiki.
 */
class DistFiles
{
    /** @var string path of the list, relative to the installation */
    public const FILE = 'data/dist-files.sha256';

    /** @var string[] top-level directories that are never listed */
    protected const SKIP = ['data', 'conf', '.git'];

    /**
     * Build the list for the files below the given directory
     *
     * @param string $root the installation directory
     * @param string $version the version the files belong to, e.g. the content of VERSION
     * @return string the list in sha256sum format, after a comment with the version
     */
    public static function create(string $root, string $version): string
    {
        $root = rtrim($root, '/') . '/';
        $files = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveCallbackFilterIterator(
                new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
                static fn(\SplFileInfo $file) => !in_array(
                    substr($file->getPathname(), strlen($root)),
                    self::SKIP,
                    true
                )
            )
        );
        foreach ($iterator as $file) {
            /** @var \SplFileInfo $file */
            if (!$file->isFile()) {
                continue;
            }
            $path = str_replace('\\', '/', substr($file->getPathname(), strlen($root)));
            $files[$path] = hash_file('sha256', $file->getPathname());
        }
        ksort($files, SORT_STRING);

        $list = '# ' . trim(str_replace(["\n", "\r"], ' ', $version)) . "\n";
        foreach ($files as $path => $hash) {
            $list .= "$hash  $path\n";
        }
        return $list;
    }

    /**
     * Write the list for the installation in the given directory
     *
     * @param string $root the installation directory
     * @return bool false when the list could not be written
     */
    public static function write(string $root): bool
    {
        $root = rtrim($root, '/') . '/';
        $version = is_file($root . 'VERSION') ? (string)file_get_contents($root . 'VERSION') : '';
        return io_saveFile($root . self::FILE, self::create($root, $version));
    }
}
