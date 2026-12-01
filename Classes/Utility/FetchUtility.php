<?php

declare(strict_types=1);

namespace DirectMailTeam\DirectMail\Utility;

use DirectMailTeam\DirectMail\Utility\Typo3ConfVarsUtility;
use GuzzleHttp\Psr7\Response;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Http\RequestFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * https://docs.guzzlephp.org/en/latest/request-options.html#verify
 */
class FetchUtility
{
    /**
     * @return resource|null
     */
    public function getStreamContext()
    {
        $context = null;
        $applicationContext = Environment::getContext();
        if ($applicationContext->isDevelopment()) {
            $globalVerify = filter_var(
                $GLOBALS['TYPO3_CONF_VARS']['HTTP']['verify'] ?? true,
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE
            );
            $verifyPeer = $globalVerify === false ? false : Typo3ConfVarsUtility::getDMConfigSSLVerifyPeer();
            $verifyPeerName = $globalVerify === false ? false : Typo3ConfVarsUtility::getDMConfigSSLVerifyPeerName();
            $context = stream_context_create(
                [
                    'ssl' => [
                        'verify_peer' => $verifyPeer,
                        'verify_peer_name' => $verifyPeerName,
                    ],
                ]
            );
        }

        return $context;
    }

    public function getResponse(string $url): Response
    {
        $context = [];
        $applicationContext = Environment::getContext();
        if ($applicationContext->isDevelopment() && !Typo3ConfVarsUtility::getDMConfigSSLVerify()) {
            $context = ['verify' => false];
        }

        return GeneralUtility::makeInstance(RequestFactory::class)->request($url, 'GET', $context);
    }

    public function getContents(string $url): string
    {
        try  {
            $respose = $this->getResponse($url);
            return (string)$respose->getBody()->getContents();
        } catch(\Exception $e) {
        }
        return '';
    }
}
