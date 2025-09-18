<?php

namespace App\Helpers;

use App\Enums\ELocale;
use App\Enums\EStoreFileType;
use Illuminate\Http\File;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class FileHelper
{
    /**
     * Check if the file type is valid and have the save path configured
     *
     * @param string $type
     * @throws \Exception
     */
    private static function validateFileType(string $type)
    {
        // Validate $type and type config
        $configPath = config("filesystems.fileStoringSubPath.$type");
        if (! EStoreFileType::isValid($type)) {
            throw new \Exception('Store type is not supported');
        }
        if (empty($configPath)) {
            throw new \Exception('Store path is not configured, please add it at config/filesystems.php');
        }
    }

    /**
     * Generate file path base on given data
     *
     * @param string $type
     * @param $fileExtension
     * @param $meta
     * @return array
     * @throws \Exception
     */
    private static function getFileStoringInfo(string $type, $fileExtension, $meta)
    {
        self::validateFileType($type);

        // Generate sub path
        $subPath = self::generateFileSubPath(Str::random(16), $fileExtension, $type, $meta);

        // Get file name
        if (EStoreFileType::hasCustomName($type) && Arr::get($meta, 'file_name')) {
            $fileName = Arr::get($meta, 'file_name').".$fileExtension";
            $subPath = str_replace(".$fileExtension", '', $subPath);
        } else {
            $fileName = pathinfo($subPath, PATHINFO_FILENAME).".$fileExtension";
        }

        // Remove file name from path
        $subPath = str_replace("/$fileName", '', $subPath);

        return [
            'sub_dir_path'   => $subPath,
            'sub_file_path'  => "$subPath/$fileName",
            'file_name'      => $fileName,
            'file_extension' => $fileExtension,
        ];
    }

    /**
     * Create file from given content, save to local storage
     *
     * @param string $type
     * @param $fileContent
     * @param $fileExtension
     * @param array $meta
     * @return false|string
     * @throws \Exception
     */
    public static function createFileOnLocal(string $type, $fileContent, $fileExtension, $meta = [])
    {
        $storingInfo = self::getFileStoringInfo($type, $fileExtension, $meta);

        try {
            self::createWritableFolder(storage_path($storingInfo['sub_dir_path']));

            if (is_string($fileContent)) {
                $fp = tmpfile();
                fwrite($fp, $fileContent);
                $metaData = stream_get_meta_data($fp);
                $fileContent = new File($metaData["uri"]);
            }

            return Storage::disk('storage')
                          ->putFileAs($storingInfo['sub_dir_path'], $fileContent, $storingInfo['file_name'], 'public');
        } catch (\Exception $e) {
            self::removeFilesFromLocal($storingInfo['sub_file_path']);

            throw $e;
        }
    }

    /**
     * Save file to local storage
     *
     * @param string $type
     * @param UploadedFile $file
     * @param array $meta
     * @return string sub path to file
     * @throws \Exception
     */
    public static function storeFileToLocal(string $type, UploadedFile $file, $meta = [])
    {
        // Get file extension
        $fileExtension = mb_strtolower($file->getClientOriginalExtension());
        if (empty($fileExtension)) {
            $fileExtension = self::getMimeFileExtension($file->getMimeType());
        }

        return self::createFileOnLocal($type, $file->getContent(), $fileExtension, $meta);
    }

    /**
     * Get file url from local storage, storage:link command required for url to work properly
     *
     * See document at: https://laravel.com/docs/8.x/filesystem#the-public-disk
     *
     * @param $subPath
     * @return string
     */
    public static function getFileUrlFromLocal($subPath)
    {
        return Storage::disk('storage')
                      ->url($subPath);
    }

    /**
     * Get physic file path from local storage
     *
     * @param $subPath
     * @return string
     */
    public static function getFilePathFromLocal($subPath)
    {
        return config('filesystems.disks.storage.root')."/$subPath";
    }

    /**
     * Remove files from local storage
     *
     * @param array $paths
     */
    public static function removeFilesFromLocal($paths = [])
    {
        if (! is_array($paths)) {
            $paths = [$paths];
        }
        foreach ($paths as $subPath) {
            if (isset($subPath) && file_exists(storage_path($subPath))) {
                unlink(storage_path($subPath));
            }
        }
    }

    /**
     * Create file from given content, save to amazon s3 storage
     *
     * @param bool $internal
     * @param string $type
     * @param $fileContent
     * @param $fileExtension
     * @param array $meta
     * @return false|string
     * @throws \Exception
     */
    public static function createFileOnS3(bool $internal, string $type, $fileContent, $fileExtension, $meta = [])
    {
        // Store file on local if config is local
        if (config('filesystems.default') == 'local') {
            return self::createFileOnLocal($type, $fileContent, $fileExtension, $meta);
        }

        $storingInfo = self::getFileStoringInfo($type, $fileExtension, $meta);

        if (is_string($fileContent)) {
            $fp = tmpfile();
            fwrite($fp, $fileContent);
            $metaData = stream_get_meta_data($fp);
            $fileContent = new File($metaData["uri"]);
        }

        // Store file
        return Storage::disk($internal ? 's3_internal' : 's3')
                      ->putFileAs($storingInfo['sub_dir_path'], $fileContent, $storingInfo['file_name'], 'public');
    }

    /**
     * Save file to amazon s3 storage
     *
     * @param bool $internal true for internal, false for external
     * @param string $type EStoreFileType
     * @param UploadedFile $file
     * @param array $meta see config/filesystems.php fileStoringSubPath for needed meta
     * @return string sub path to file
     * @throws \Exception
     */
    public static function storeFileToS3(bool $internal, string $type, UploadedFile $file, $meta = [])
    {
        // Store file on local if config is local
        if (config('filesystems.default') == 'local') {
            return self::storeFileToLocal($type, $file, $meta);
        }

        // Get file extension
        $fileExtension = mb_strtolower($file->getClientOriginalExtension());
        if (empty($fileExtension)) {
            $fileExtension = self::getMimeFileExtension($file->getMimeType());
        }

        return self::createFileOnS3($internal, $type, $file, $fileExtension, $meta);
    }

    /**
     * Get file url from amazon s3 storage to read
     *
     * @param bool $internal true for internal, false for external
     * @param string $path
     * @return string url from s3
     */
    public static function getFilePathFromS3(bool $internal, string $path)
    {
        // Get file url on local if config is local
        if (config('filesystems.default') == 'local') {
            return self::getFilePathFromLocal($path);
        }

        return Storage::disk($internal ? 's3_internal' : 's3')
                      ->url($path);
    }

    /**
     * Get file url from amazon s3 storage to return to user
     *
     * @param bool $internal true for internal, false for external
     * @param string $path
     * @return string url from s3
     */
    public static function getFileUrlFromS3(bool $internal, string $path)
    {
        // Get file url on local if config is local
        if (config('filesystems.default') == 'local') {
            return self::getFileUrlFromLocal($path);
        }

        return Storage::disk($internal ? 's3_internal' : 's3')
                      ->url($path);
    }

    /**
     * remove files from amazon s3 storage
     *
     * @param bool $internal
     * @param array $paths
     */
    public static function removeFilesFromS3(bool $internal, $paths = [])
    {
        if (! is_array($paths)) {
            $paths = [$paths];
        }

        // Remove file on local if config is local
        if (config('filesystems.default') == 'local') {
            self::removeFilesFromLocal($paths);

            return;
        }

        $storage = Storage::disk($internal ? 's3_internal' : 's3');

        foreach ($paths as $subPath) {
            if (isset($subPath) && file_exists($storage->exists($subPath))) {
                $storage->delete($subPath);
            }
        }
    }

    /**
     * Generate store path from given info
     *
     * @param $fileName
     * @param $fileExtension
     * @param $type
     * @param array $meta
     * @return string
     */
    private static function generateFileSubPath($fileName, $fileExtension, $type, $meta = [])
    {
        do {
            $fileName = hash('md5', $fileName.(string) Carbon::now()->timestamp);
            $subPath = str_replace([
                '{yymm}',
                '{hash}',
                '{extension}',
            ], [
                Carbon::now()->format('ym'),
                $fileName,
                $fileExtension,
            ], config("filesystems.fileStoringSubPath.$type"));
            if (EStoreFileType::hasCustomPathOption($type)) {
                foreach ((array) $meta as $key => $val) {
                    $subPath = str_replace('{'.$key.'}', $val, $subPath);
                }
            }
        } while (file_exists(storage_path($subPath)));

        return $subPath;
    }

    public static function getMimeExtensionArray()
    {
        return [
            'video/3gpp2'                                                               => '3g2',
            'video/3gp'                                                                 => '3gp',
            'video/3gpp'                                                                => '3gp',
            'application/x-compressed'                                                  => '7zip',
            'audio/x-acc'                                                               => 'aac',
            'audio/ac3'                                                                 => 'ac3',
            'application/postscript'                                                    => 'ai',
            'audio/x-aiff'                                                              => 'aif',
            'audio/aiff'                                                                => 'aif',
            'audio/x-au'                                                                => 'au',
            'video/x-msvideo'                                                           => 'avi',
            'video/msvideo'                                                             => 'avi',
            'video/avi'                                                                 => 'avi',
            'application/x-troff-msvideo'                                               => 'avi',
            'application/macbinary'                                                     => 'bin',
            'application/mac-binary'                                                    => 'bin',
            'application/x-binary'                                                      => 'bin',
            'application/x-macbinary'                                                   => 'bin',
            'image/bmp'                                                                 => 'bmp',
            'image/x-bmp'                                                               => 'bmp',
            'image/x-bitmap'                                                            => 'bmp',
            'image/x-xbitmap'                                                           => 'bmp',
            'image/x-win-bitmap'                                                        => 'bmp',
            'image/x-windows-bmp'                                                       => 'bmp',
            'image/ms-bmp'                                                              => 'bmp',
            'image/x-ms-bmp'                                                            => 'bmp',
            'application/bmp'                                                           => 'bmp',
            'application/x-bmp'                                                         => 'bmp',
            'application/x-win-bitmap'                                                  => 'bmp',
            'application/cdr'                                                           => 'cdr',
            'application/coreldraw'                                                     => 'cdr',
            'application/x-cdr'                                                         => 'cdr',
            'application/x-coreldraw'                                                   => 'cdr',
            'image/cdr'                                                                 => 'cdr',
            'image/x-cdr'                                                               => 'cdr',
            'zz-application/zz-winassoc-cdr'                                            => 'cdr',
            'application/mac-compactpro'                                                => 'cpt',
            'application/pkix-crl'                                                      => 'crl',
            'application/pkcs-crl'                                                      => 'crl',
            'application/x-x509-ca-cert'                                                => 'crt',
            'application/pkix-cert'                                                     => 'crt',
            'text/css'                                                                  => 'css',
            'text/csv'                                                                  => 'csv',
            'text/comma-separated-values'                                               => 'csv',
            'text/x-comma-separated-values'                                             => 'csv',
            'application/vnd.msexcel'                                                   => 'csv',
            'application/x-director'                                                    => 'dcr',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document'   => 'docx',
            'application/x-dvi'                                                         => 'dvi',
            'message/rfc822'                                                            => 'eml',
            'application/x-msdownload'                                                  => 'exe',
            'video/x-f4v'                                                               => 'f4v',
            'audio/x-flac'                                                              => 'flac',
            'video/x-flv'                                                               => 'flv',
            'image/gif'                                                                 => 'gif',
            'application/gpg-keys'                                                      => 'gpg',
            'application/x-gtar'                                                        => 'gtar',
            'application/x-gzip'                                                        => 'gzip',
            'application/mac-binhex40'                                                  => 'hqx',
            'application/mac-binhex'                                                    => 'hqx',
            'application/x-binhex40'                                                    => 'hqx',
            'application/x-mac-binhex40'                                                => 'hqx',
            'text/html'                                                                 => 'html',
            'image/x-icon'                                                              => 'ico',
            'image/x-ico'                                                               => 'ico',
            'image/vnd.microsoft.icon'                                                  => 'ico',
            'text/calendar'                                                             => 'ics',
            'application/java-archive'                                                  => 'jar',
            'application/x-java-application'                                            => 'jar',
            'application/x-jar'                                                         => 'jar',
            'image/jp2'                                                                 => 'jp2',
            'video/mj2'                                                                 => 'jp2',
            'image/jpx'                                                                 => 'jp2',
            'image/jpm'                                                                 => 'jp2',
            'image/jpeg'                                                                => 'jpeg',
            'image/pjpeg'                                                               => 'jpeg',
            'application/x-javascript'                                                  => 'js',
            'application/json'                                                          => 'json',
            'text/json'                                                                 => 'json',
            'application/vnd.google-earth.kml+xml'                                      => 'kml',
            'application/vnd.google-earth.kmz'                                          => 'kmz',
            'text/x-log'                                                                => 'log',
            'audio/x-m4a'                                                               => 'm4a',
            'application/vnd.mpegurl'                                                   => 'm4u',
            'audio/midi'                                                                => 'mid',
            'application/vnd.mif'                                                       => 'mif',
            'video/quicktime'                                                           => 'mov',
            'video/x-sgi-movie'                                                         => 'movie',
            'audio/mpeg'                                                                => 'mp3',
            'audio/mpg'                                                                 => 'mp3',
            'audio/mpeg3'                                                               => 'mp3',
            'audio/mp3'                                                                 => 'mp3',
            'video/mp4'                                                                 => 'mp4',
            'video/mpeg'                                                                => 'mpeg',
            'application/oda'                                                           => 'oda',
            'audio/ogg'                                                                 => 'ogg',
            'video/ogg'                                                                 => 'ogg',
            'application/ogg'                                                           => 'ogg',
            'application/x-pkcs10'                                                      => 'p10',
            'application/pkcs10'                                                        => 'p10',
            'application/x-pkcs12'                                                      => 'p12',
            'application/x-pkcs7-signature'                                             => 'p7a',
            'application/pkcs7-mime'                                                    => 'p7c',
            'application/x-pkcs7-mime'                                                  => 'p7c',
            'application/x-pkcs7-certreqresp'                                           => 'p7r',
            'application/pkcs7-signature'                                               => 'p7s',
            'application/pdf'                                                           => 'pdf',
            'application/octet-stream'                                                  => 'pdf',
            'application/x-x509-user-cert'                                              => 'pem',
            'application/x-pem-file'                                                    => 'pem',
            'application/pgp'                                                           => 'pgp',
            'application/x-httpd-php'                                                   => 'php',
            'application/php'                                                           => 'php',
            'application/x-php'                                                         => 'php',
            'text/php'                                                                  => 'php',
            'text/x-php'                                                                => 'php',
            'application/x-httpd-php-source'                                            => 'php',
            'image/png'                                                                 => 'png',
            'image/x-png'                                                               => 'png',
            'application/powerpoint'                                                    => 'ppt',
            'application/vnd.ms-powerpoint'                                             => 'ppt',
            'application/vnd.ms-office'                                                 => 'ppt',
            'application/msword'                                                        => 'doc',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
            'application/x-photoshop'                                                   => 'psd',
            'image/vnd.adobe.photoshop'                                                 => 'psd',
            'audio/x-realaudio'                                                         => 'ra',
            'audio/x-pn-realaudio'                                                      => 'ram',
            'application/x-rar'                                                         => 'rar',
            'application/rar'                                                           => 'rar',
            'application/x-rar-compressed'                                              => 'rar',
            'audio/x-pn-realaudio-plugin'                                               => 'rpm',
            'application/x-pkcs7'                                                       => 'rsa',
            'text/rtf'                                                                  => 'rtf',
            'text/richtext'                                                             => 'rtx',
            'video/vnd.rn-realvideo'                                                    => 'rv',
            'application/x-stuffit'                                                     => 'sit',
            'application/smil'                                                          => 'smil',
            'text/srt'                                                                  => 'srt',
            'image/svg+xml'                                                             => 'svg',
            'application/x-shockwave-flash'                                             => 'swf',
            'application/x-tar'                                                         => 'tar',
            'application/x-gzip-compressed'                                             => 'tgz',
            'image/tiff'                                                                => 'tiff',
            'text/plain'                                                                => 'txt',
            'text/x-vcard'                                                              => 'vcf',
            'application/videolan'                                                      => 'vlc',
            'text/vtt'                                                                  => 'vtt',
            'audio/x-wav'                                                               => 'wav',
            'audio/wave'                                                                => 'wav',
            'audio/wav'                                                                 => 'wav',
            'application/wbxml'                                                         => 'wbxml',
            'video/webm'                                                                => 'webm',
            'audio/x-ms-wma'                                                            => 'wma',
            'application/wmlc'                                                          => 'wmlc',
            'video/x-ms-wmv'                                                            => 'wmv',
            'video/x-ms-asf'                                                            => 'wmv',
            'application/xhtml+xml'                                                     => 'xhtml',
            'application/excel'                                                         => 'xl',
            'application/msexcel'                                                       => 'xls',
            'application/x-msexcel'                                                     => 'xls',
            'application/x-ms-excel'                                                    => 'xls',
            'application/x-excel'                                                       => 'xls',
            'application/x-dos_ms_excel'                                                => 'xls',
            'application/xls'                                                           => 'xls',
            'application/x-xls'                                                         => 'xls',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'         => 'xlsx',
            'application/vnd.ms-excel'                                                  => 'xlsx',
            'application/xml'                                                           => 'xml',
            'text/xml'                                                                  => 'xml',
            'text/xsl'                                                                  => 'xsl',
            'application/xspf+xml'                                                      => 'xspf',
            'application/x-compress'                                                    => 'z',
            'application/x-zip'                                                         => 'zip',
            'application/zip'                                                           => 'zip',
            'application/x-zip-compressed'                                              => 'zip',
            'application/s-compressed'                                                  => 'zip',
            'multipart/x-zip'                                                           => 'zip',
            'text/x-scriptzsh'                                                          => 'zsh',
        ];
    }

    /**
     * Copy from https://gist.github.com/alexcorvi/df8faecb59e86bee93411f6a7967df2c#gistcomment-2722664
     *
     * @param $mime
     * @return bool|mixed
     */
    public static function getMimeFileExtension($mime)
    {
        $mimeMap = self::getMimeExtensionArray();

        return isset($mimeMap[$mime]) === true ? $mimeMap[$mime] : false;
    }

    /**
     * This functions check recursive permissions and recursive existence parent folders,
     * before creating a folder. To avoid the generation of errors/warnings.
     *
     * @return bool
     *     true folder has been created or exist and writable.
     *     False folder not exist and cannot be created.
     */
    public static function createWritableFolder($folder)
    {
        if (file_exists($folder)) {
            // Folder exist.
            return is_writable($folder);
        }
        // Folder not exit, check parent folder.
        $folderParent = dirname($folder);
        if ($folderParent != '.' && $folderParent != '/') {
            if (! static::createWritableFolder(dirname($folder))) {
                // Failed to create folder parent.
                return false;
            }
            // Folder parent created.
        }

        if (is_writable($folderParent)) {
            // Folder parent is writable.
            if (mkdir($folder, 0777, true)) {
                // Folder created.
                return true;
            }
            // Failed to create folder.
        }

        // Folder parent is not writable.
        return false;
    }

    /**
     * This functions check recursive permissions and recursive existence parent folders,
     * before creating a file/folder. To avoid the generation of errors/warnings.
     *
     * @return bool
     *     true has been created or file exist and writable.
     *     False file not exist and cannot be created.
     */
    public static function createWritableFile($file)
    {
        // Check if conf file exist.
        if (file_exists($file)) {
            // check if conf file is writable.
            return is_writable($file);
        }

        // Check if conf folder exist and try to create conf file.
        if (static::createWritableFolder(dirname($file)) && ($handle = fopen($file, 'a'))) {
            fclose($handle);

            return true; // File conf created.
        }

        // Inaccessible conf file.
        return false;
    }

    /**
     * @param bool $internal true for internal, false for external
     * @param string $type EStoreFileType
     * @param UploadedFile $file
     * @param array $meta see config/filesystems.php fileStoringSubPath for needed meta
     * @return string sub path to file
     * @throws \Exception
     */
    public static function storeFile(bool $internal, string $type, UploadedFile $file, $meta = [])
    {
        // Store file on local if config is local
        if (config('filesystems.default') == 'local') {
            return self::storeFileToLocal($type, $file, $meta);
        } else {
            return self::storeFileToS3($internal, $type, $file, $meta);
        }
    }

    /**
     * Remove files
     */
    public static function removeFiles(bool $internal, $paths = [])
    {
        if (config('filesystems.default') == 'local') {
            self::removeFilesFromLocal($paths);
        } else {
            self::removeFilesFromS3($internal, $paths);
        }
    }

    /**
     * Get file url
     */
    public static function getFileUrl(bool $internal, string $path)
    {
        if (config('filesystems.default') == 'local') {
            return self::getFileUrlFromLocal($path);
        } else {
            return self::getFileUrlFromS3($internal, $path);
        }
    }

    /**
     * Create csv file from array, headers included in array
     *
     * @param array $data An array of values, headers included
     * @param string $delimiter [optional] <p>
     * The optional delimiter parameter sets the field
     * delimiter (one character only).
     * </p>
     * @param string $enclosure [optional] <p>
     * The optional enclosure parameter sets the field
     * enclosure (one character only).
     * </p>
     * @param string $escape_char [optional] <p>
     * The optional escape_char parameter sets the escape character (one character only).
     * </p>
     * @return string
     */
    public static function createCsvFile(
        array $data,
        string $delimiter = ',',
        string $enclosure = '"',
        string $escape_char = "\\"
    ) {
        $f = fopen('php://memory', 'r+');
        foreach ($data as $item) {
            fputcsv($f, $item, $delimiter, $enclosure, $escape_char);
        }
        rewind($f);

        return stream_get_contents($f);
    }

    /**
     * @param $stream
     * @param string $separator
     * @param string $enclosure
     * @param string $escape
     * @return false|string[]
     */
    public static function fgetcsv($stream, string $separator = ',', string $enclosure = '"', string $escape = '\\')
    {
        if (($row = fgets($stream)) === false) {
            return false;
        };
        $row = rtrim($row);
        $row = str_replace($enclosure, '', (string) $row);

        return explode($separator, $row);
    }

    /**
     * @param array $headers
     * @param array $records
     *
     * @return string
     */
    public static function createExcelFile(array $headers, array $records) {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // write headers
        $rowIterator = $sheet->getRowIterator(1);
        $cellIterator = $rowIterator->current()->getCellIterator();
        foreach ($headers as $header) {
            $cell = $cellIterator->current();
            $cell->setValue($header);
            self::setHeaderStyle($cell);

            // re-arrange col width
            $sheet->getColumnDimension($cell->getColumn())->setAutoSize(true);

            $cellIterator->next();
        }

        //write data
        $rowIterator->next();
        foreach ($records as $record) {
            $cellIterator = $rowIterator->current()->getCellIterator();

            // set data
            foreach ($record as $cellData) {
                $cell = $cellIterator->current();

                $cell->setValue($cellData);

                $styleOptions = [];
                self::setContentStyle($cell);

                // re-arrange col width
                if (Arr::get($styleOptions, 'autoWidthSize', true) && empty($styleOptions['widthSize'])) {
                    $sheet->getColumnDimension($cell->getColumn())->setAutoSize(true);
                }

                // re-arrange col height
                if (Arr::get($styleOptions, 'autoHeightSize', true)) {
                    $sheet->getRowDimension($cell->getRow())->setRowHeight(-1);
                }

                // wrap text
                if (Arr::get($styleOptions, 'wrapText', false)) {
                    $cell->getStyle()->getAlignment()->setWrapText(true);
                }

                $cellIterator->next();
            }
            $rowIterator->next();
        }

        //temporarily save the file on the server, then load the content into a variable and serve it as a download file
        $fileName = Str::random(32).'.xlsx';
        try {
            $writer = new Xlsx($spreadsheet);
            $writer->save($fileName);
            $content = file_get_contents($fileName);

            unlink($fileName);
        } catch (\Throwable $th) {
            throw $th;
        }

        return $content;
    }

    private static function setHeaderStyle(Cell $cell) {
        $styleArr = [
            'font' => [
                'bold' => true,
                'color' => [
                    'rgb' => '203864'
                ],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ];
        $cell->getStyle()->applyFromArray($styleArr);
        $cell->getWorksheet()->getRowDimension($cell->getRow())->setRowHeight(30);
    }

    private static function setContentStyle(Cell $cell, array $options = []) {
        $styleArr = [
            'font' => [
                'size' => 11,
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wraptext' => true,
            ],
        ];
        switch (Arr::get($options, 'dataType')) {
            case 'number':
                $styleArr['alignment']['horizontal'] = Alignment::HORIZONTAL_RIGHT;
                break;
            case 'text':
                $styleArr['alignment']['horizontal'] = Alignment::HORIZONTAL_LEFT;
                break;
        }

        $cell->getStyle()->applyFromArray($styleArr);

        if (Arr::has($options, 'widthSize')) {
            $cell->getWorksheet()->getColumnDimension($cell->getColumn())
                ->setWidth(Arr::get($options, 'widthSize'));
        }
    }
}
