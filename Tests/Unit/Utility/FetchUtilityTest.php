<?php

declare(strict_types=1);

namespace DirectMailTeam\DirectMail\Tests\Unit\Utility;

/*
 * This file is part of the TYPO3 CMS project.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 * The TYPO3 project - inspiring people to share!
 */

use DirectMailTeam\DirectMail\Utility\FetchUtility;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Core\ApplicationContext;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Http\RequestFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class FetchUtilityTest extends UnitTestCase
{
    protected bool $backupEnvironment = true;
    protected bool $resetSingletonInstances = true;

    private mixed $previousHttpConfig = null;
    private bool $hadHttpConfig = false;
    private mixed $previousDmConfig = null;
    private bool $hadDmConfig = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->hadHttpConfig = array_key_exists('HTTP', $GLOBALS['TYPO3_CONF_VARS'] ?? []);
        $this->previousHttpConfig = $GLOBALS['TYPO3_CONF_VARS']['HTTP'] ?? null;
        $this->hadDmConfig = array_key_exists('direct_mail', $GLOBALS['TYPO3_CONF_VARS']['EXTCONF'] ?? []);
        $this->previousDmConfig = $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['direct_mail'] ?? null;
    }

    protected function tearDown(): void
    {
        if ($this->hadHttpConfig) {
            $GLOBALS['TYPO3_CONF_VARS']['HTTP'] = $this->previousHttpConfig;
        } else {
            unset($GLOBALS['TYPO3_CONF_VARS']['HTTP']);
        }
        if ($this->hadDmConfig) {
            $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['direct_mail'] = $this->previousDmConfig;
        } else {
            unset($GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['direct_mail']);
        }
        parent::tearDown();
    }

    #[Test]
    public function getResponseDoesNotOverrideGlobalVerifyInDevelopmentWhenSslVerifyIsEnabled(): void
    {
        Environment::initialize(new ApplicationContext('Development'), true, false, '', '', '', '', '', '');
        $GLOBALS['TYPO3_CONF_VARS']['HTTP'] = ['verify' => false];
        $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['direct_mail'] = ['SSLVerify' => '1'];

        $url = 'https://example.test/?id=1014';
        $expectedResponse = new Response(200, [], 'ok');

        $requestFactory = $this->createMock(RequestFactory::class);
        $requestFactory->expects(self::once())
            ->method('request')
            ->with($url, 'GET', [])
            ->willReturn($expectedResponse);
        GeneralUtility::addInstance(RequestFactory::class, $requestFactory);

        $subject = new FetchUtility();
        $response = $subject->getResponse($url);

        self::assertSame($expectedResponse, $response);
    }

    #[Test]
    public function getResponseSetsVerifyFalseInDevelopmentWhenSslVerifyIsDisabled(): void
    {
        Environment::initialize(new ApplicationContext('Development'), true, false, '', '', '', '', '', '');
        $GLOBALS['TYPO3_CONF_VARS']['HTTP'] = ['verify' => true];
        $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['direct_mail'] = ['SSLVerify' => '0'];

        $url = 'https://example.test/?id=1014';
        $expectedResponse = new Response(200, [], 'ok');

        $requestFactory = $this->createMock(RequestFactory::class);
        $requestFactory->expects(self::once())
            ->method('request')
            ->with($url, 'GET', ['verify' => false])
            ->willReturn($expectedResponse);
        GeneralUtility::addInstance(RequestFactory::class, $requestFactory);

        $subject = new FetchUtility();
        $response = $subject->getResponse($url);

        self::assertSame($expectedResponse, $response);
    }

    #[Test]
    public function getResponseIgnoresSslVerifyInProduction(): void
    {
        Environment::initialize(new ApplicationContext('Production'), true, false, '', '', '', '', '', '');
        $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['direct_mail'] = ['SSLVerify' => '0'];

        $url = 'https://example.test/?id=1014';
        $expectedResponse = new Response(200, [], 'ok');

        $requestFactory = $this->createMock(RequestFactory::class);
        $requestFactory->expects(self::once())
            ->method('request')
            ->with($url, 'GET', [])
            ->willReturn($expectedResponse);
        GeneralUtility::addInstance(RequestFactory::class, $requestFactory);

        $subject = new FetchUtility();
        $response = $subject->getResponse($url);

        self::assertSame($expectedResponse, $response);
    }

    #[Test]
    public function getStreamContextDisablesPeerVerificationWhenGlobalHttpVerifyIsFalseInDevelopment(): void
    {
        Environment::initialize(new ApplicationContext('Development'), true, false, '', '', '', '', '', '');
        $GLOBALS['TYPO3_CONF_VARS']['HTTP'] = ['verify' => false];
        $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['direct_mail'] = [
            'SSLVerifyPeer' => '1',
            'SSLVerifyPeerName' => '1',
        ];

        $subject = new FetchUtility();
        $context = $subject->getStreamContext();

        self::assertIsResource($context);
        $options = stream_context_get_options($context);
        self::assertFalse($options['ssl']['verify_peer']);
        self::assertFalse($options['ssl']['verify_peer_name']);
    }

    #[Test]
    public function getStreamContextPreservesPeerSettingsWhenGlobalHttpVerifyIsTrueInDevelopment(): void
    {
        Environment::initialize(new ApplicationContext('Development'), true, false, '', '', '', '', '', '');
        $GLOBALS['TYPO3_CONF_VARS']['HTTP'] = ['verify' => true];
        $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['direct_mail'] = [
            'SSLVerifyPeer' => '1',
            'SSLVerifyPeerName' => '1',
        ];

        $subject = new FetchUtility();
        $context = $subject->getStreamContext();

        self::assertIsResource($context);
        $options = stream_context_get_options($context);
        self::assertTrue($options['ssl']['verify_peer']);
        self::assertTrue($options['ssl']['verify_peer_name']);
    }
}
