
<?php
// MID Quiz - Shared File Storage Functions

require_once __DIR__ . "/config.php";

/**
 * Read data from a JSON text file.
 * Returns an array.
 */
function readData($file) {
    if (!is_file($file)) {
        throw new RuntimeException("Storage file not found.");
    }

    $handle = fopen($file, "r");

    if ($handle === false) {
        throw new RuntimeException("Could not open storage file.");
    }

    try {
        if (!flock($handle, LOCK_SH)) {
            throw new RuntimeException("Could not lock file.");
        }

        $contents = stream_get_contents($handle);

        if ($contents === false) {
            throw new RuntimeException("Could not read file.");
        }

        $data = json_decode(
            $contents,
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        if (!is_array($data) || !array_is_list($data)) {
            throw new RuntimeException("Invalid storage format.");
        }

        return $data;
    } finally {
        flock($handle, LOCK_UN);
        fclose($handle);
    }
}

/**
 * Safely update a JSON text file.
 *
 * The callback receives the current array and must
 * return the updated array.
 *
 * Reading and writing happen under the same lock.
 */
function updateData($file, $callback) {
    if (!is_file($file)) {
        throw new RuntimeException("Storage file not found.");
    }

    $handle = fopen($file, "r+");

    if ($handle === false) {
        throw new RuntimeException("Could not open storage file.");
    }

    try {
        if (!flock($handle, LOCK_EX)) {
            throw new RuntimeException("Could not lock file.");
        }

        $contents = stream_get_contents($handle);

        if ($contents === false) {
            throw new RuntimeException("Could not read file.");
        }

        $data = json_decode(
            $contents,
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        if (!is_array($data) || !array_is_list($data)) {
            throw new RuntimeException("Invalid storage format.");
        }

        $updated = $callback($data);

        if (!is_array($updated) || !array_is_list($updated)) {
            throw new RuntimeException("Invalid updated data.");
        }

        $json = json_encode(
            $updated,
            JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR
        ) . "\n";

        // Keep a backup copy of the original data
        // in memory until the write completes.
        rewind($handle);

        $length = strlen($json);
        $written = 0;

        while ($written < $length) {
            $result = fwrite(
                $handle,
                substr($json, $written)
            );

            if ($result === false || $result === 0) {
                throw new RuntimeException("Write failed.");
            }

            $written += $result;
        }

        if (!ftruncate($handle, $length)) {
            throw new RuntimeException("Truncate failed.");
        }

        if (!fflush($handle)) {
            throw new RuntimeException("Flush failed.");
        }

        return $updated;
    } finally {
        flock($handle, LOCK_UN);
        fclose($handle);
    }
}

/**
 * Add one new record to a JSON text file.
 */
function appendData($file, $record) {
    updateData($file, function ($data) use ($record) {
        $data[] = $record;
        return $data;
    });
}
