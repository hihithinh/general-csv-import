<?php

namespace App\Helpers;

class Logger
{
    public static function logUserSubmission($content, $context = [])
    {
        if (empty($content)) {
            return;
        }
        try {
            $logger = new \Monolog\Logger('user-submission');
            $logger->pushHandler(new \Monolog\Handler\StreamHandler(storage_path('logs/user-submission.log')));
            $logger->info($content, $context);
        } catch (Exception $e) {
            logger()->warning('log submission failed', [
                'content' => $content,
                'context' => $context,
                'error'   => $e,
            ]);
        }
    }

    public static function logControllableException(\Throwable $throwable)
    {
        $logger = new \Monolog\Logger('exceptions');
        $logger->pushHandler(new \Monolog\Handler\StreamHandler(storage_path('logs/exceptions.log')));
        try {
            $logger->error($throwable);
        } catch (\Throwable $t) {
            $logger->error('Log error', [
                'throwable'     => $throwable,
                'log exception' => $t,
            ]);
        }
    }

    public static function logSendEmail($content, $context = [])
    {
        if (empty($content)) {
            return;
        }

        try {
            $logger = new \Monolog\Logger('send-email');
            $logger->pushHandler(new \Monolog\Handler\StreamHandler(storage_path('logs/send-email.log')));
            $logger->info($content, $context);
        } catch (Exception $e) {
            logger()->warning('log sending-email failed', [
                'content' => $content,
                'context' => $context,
                'error'   => $e,
            ]);
        }
    }

    /**
     * @param $success true:success false:failed
     * @param $message
     * @param array $context
     */
    public static function logFileCleaningStatus(bool $success, $message, $context = [])
    {
        if (empty($message)) {
            return;
        }

        try {
            $logger = new \Monolog\Logger('file-clean');
            $logger->pushHandler(new \Monolog\Handler\StreamHandler(storage_path('logs/file-cleaning.log')));
            if ($success) {
                $logger->info($message, $context);
            } else {
                $logger->error($message, $context);
            }
        } catch (\Exception $e) {
            logger()->warning('log file cleaning failed', [
                'message' => $message,
                'context' => $context,
                'error'   => $e,
            ]);
        }
    }

    /**
     * @param $content
     * @param $context
     *
     * @return void
     */
    public static function logAppleRequest($content, $context = [])
    {
        if (empty($content)) {
            return;
        }
        try {
            $logger = new \Monolog\Logger('apple');
            $logger->pushHandler(new \Monolog\Handler\StreamHandler(storage_path('logs/apple.log')));
            $logger->info($content, $context);
        } catch (\Exception $e) {
            logger()->warning('log apple failed', [
                'content' => $content,
                'context' => $context,
                'error'   => $e,
            ]);
        }
    }
}
