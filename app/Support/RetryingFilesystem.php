<?php

namespace App\Support;

use ErrorException;
use Illuminate\Filesystem\Filesystem;

/**
 * Laravel saves a compiled view by writing a temp file and renaming it over the target.
 * On Windows the rename fails with "Access is denied" while Defender, the indexer or a second
 * request has the target open. Try a few times, then write the file directly.
 */
class RetryingFilesystem extends Filesystem
{
    public function replace($path, $content, $mode = null)
    {
        $lastError = null;

        for ($try = 0; $try < 5; $try++) {
            try {
                parent::replace($path, $content, $mode);

                return;
            } catch (ErrorException $e) {
                $lastError = $e;
                $this->removeStrayTempFiles($path);
                usleep(60000 * ($try + 1));
            }
        }

        // Last resort: write in place (not atomic, but the compiled view is rebuilt on any later failure).
        if (@file_put_contents($path, $content, LOCK_EX) === false) {
            throw $lastError;
        }
    }

    /** Temp files are named after the target's file name by tempnam(); remove the ones a failed rename left behind. */
    private function removeStrayTempFiles(string $path): void
    {
        foreach (glob(dirname($path) . DIRECTORY_SEPARATOR . '*.tmp') ?: [] as $tmp) {
            if (filemtime($tmp) < time() - 30) {
                @unlink($tmp);
            }
        }
    }
}
