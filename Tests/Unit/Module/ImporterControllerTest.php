<?php

declare(strict_types=1);

namespace DirectMailTeam\DirectMail\Tests\Unit\Module;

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

use DirectMailTeam\DirectMail\Module\ImporterController;
use PHPUnit\Framework\Attributes\Test;
use Psr\EventDispatcher\EventDispatcherInterface;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Resource\DefaultUploadFolderResolver;
use TYPO3\CMS\Core\SysLog\Type as SystemLogType;
use TYPO3\CMS\Core\Utility\File\ExtendedFileUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class ImporterControllerTest extends UnitTestCase
{
    protected bool $resetSingletonInstances = true;

    private mixed $previousDoNotCheckReferer = null;
    private bool $hadDoNotCheckReferer = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->hadDoNotCheckReferer = array_key_exists('doNotCheckReferer', $GLOBALS['TYPO3_CONF_VARS']['SYS'] ?? []);
        $this->previousDoNotCheckReferer = $GLOBALS['TYPO3_CONF_VARS']['SYS']['doNotCheckReferer'] ?? null;
        $GLOBALS['TYPO3_CONF_VARS']['SYS']['doNotCheckReferer'] = false;
    }

    protected function tearDown(): void
    {
        if ($this->hadDoNotCheckReferer) {
            $GLOBALS['TYPO3_CONF_VARS']['SYS']['doNotCheckReferer'] = $this->previousDoNotCheckReferer;
        } else {
            unset($GLOBALS['TYPO3_CONF_VARS']['SYS']['doNotCheckReferer']);
        }
        parent::tearDown();
    }

    #[Test]
    public function writeTempFileLogsEmptyRefererHostWithoutUndefinedArrayKeyWarning(): void
    {
        $beUser = $this->createMock(BackendUserAuthentication::class);
        $beUser->expects(self::once())
            ->method('getFilePermissions')
            ->willReturn([]);
        $beUser->expects(self::once())
            ->method('writeLog')
            ->with(
                SystemLogType::FILE,
                0,
                2,
                1,
                'Referer host "%s" and server host "%s" did not match!',
                ['', 'example.test']
            );

        $extendedFileUtility = $this->createStub(ExtendedFileUtility::class);
        GeneralUtility::addInstance(ExtendedFileUtility::class, $extendedFileUtility);

        $subject = new ImporterController(
            moduleTemplateFactory: $this->createModuleTemplateFactory(),
            eventDispatcher: $this->createStub(EventDispatcherInterface::class),
            beUser: $beUser,
            httpReferer: '',
            requestHostOnly: 'example.test',
        );

        $result = $subject->writeTempFile('email\ntest@example.com', '', 0);

        self::assertSame(['newFile' => '', 'newFileUid' => 0], $result);
    }

    #[Test]
    public function checkUploadLogsEmptyRefererHostWithoutUndefinedArrayKeyWarning(): void
    {
        $beUser = $this->createMock(BackendUserAuthentication::class);
        $beUser->expects(self::once())
            ->method('writeLog')
            ->with(
                SystemLogType::FILE,
                0,
                2,
                1,
                'Referer host "%s" and server host "%s" did not match!',
                ['', 'example.test']
            );

        $extendedFileUtility = $this->createStub(ExtendedFileUtility::class);
        GeneralUtility::addInstance(ExtendedFileUtility::class, $extendedFileUtility);

        $subject = new ImporterController(
            moduleTemplateFactory: $this->createModuleTemplateFactory(),
            eventDispatcher: $this->createStub(EventDispatcherInterface::class),
            beUser: $beUser,
            httpReferer: '',
            requestHostOnly: 'example.test',
        );

        $result = $subject->checkUpload();

        self::assertSame(['newFile' => '', 'newFileUid' => 0], $result);
    }

    #[Test]
    public function userTempFolderReturnsEmptyStringWhenNoUploadFolderIsResolved(): void
    {
        $beUser = $this->createStub(BackendUserAuthentication::class);
        $resolver = $this->createMock(DefaultUploadFolderResolver::class);
        $resolver->expects(self::once())
            ->method('resolve')
            ->with($beUser)
            ->willReturn(false);
        GeneralUtility::addInstance(DefaultUploadFolderResolver::class, $resolver);

        $subject = new ImporterController(
            moduleTemplateFactory: $this->createModuleTemplateFactory(),
            eventDispatcher: $this->createStub(EventDispatcherInterface::class),
            beUser: $beUser,
        );

        self::assertSame('', $subject->userTempFolder());
    }

    private function createModuleTemplateFactory(): ModuleTemplateFactory
    {
        return (new \ReflectionClass(ModuleTemplateFactory::class))->newInstanceWithoutConstructor();
    }
}
