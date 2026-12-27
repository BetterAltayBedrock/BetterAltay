<?php

/*
 * BetterAltay - Minecraft: Bedrock Edition server software
 * https://github.com/BetterAltayBedrock/BetterAltay
 *
 * Developed and maintained by the BetterAltay contributors.
 *
 * SPDX-License-Identifier: LGPL-3.0-or-later
 * See the LICENSE file for the full license text.
 */

declare(strict_types=1);

namespace BetterAltay\Network\Transport\NetherNet\Thread;

use BetterAltay\Nethernet\Runtime;
use BetterAltay\Nethernet\TransportException;
use BetterAltay\Nethernet\TransportStatus;
use BetterAltay\Nethernet\XboxAccount;
use BetterAltay\Network\Transport\NetherNet\Identity\SecretFile;
use SensitiveParameter;
use ThreadedLogger;

use function intdiv;

/** Signs in the Xbox account that publishes the server. The first time a person enters a code that the log shows. */
final class NetherNetXboxSignIn
{
    private const int RETRY_INTERVAL_MILLISECONDS = 60_000;
    private const int SECONDS_PER_MINUTE = 60;

    private readonly SecretFile $tokenFile;
    private bool $isCodeShown = false;

    public function __construct(private readonly Runtime $runtime, string $tokenPath,
        private readonly ThreadedLogger $logger)
    {
        $this->tokenFile = new SecretFile($tokenPath);
    }

    /**
     * Waits until the account is signed in. While the services do not answer it tries again.
     *
     * @throws TransportException when nobody entered the code, or the account was refused
     */
    public function wait(): XboxAccount
    {
        while (true) {
            $this->isCodeShown = false;
            $token = $this->tokenFile->read();
            try {
                return $this->runtime->signInXbox([
                    NetherNetXboxOption::ON_DEVICE_CODE => $this->showCode(...),
                    NetherNetXboxOption::ON_REFRESH_TOKEN => $this->saveToken(...),
                    NetherNetXboxOption::ON_SIGNED_OUT => $this->warnSignedOut(...),
                ] + ($token === "" ? [] : [NetherNetXboxOption::REFRESH_TOKEN => $token]));
            } catch (TransportException $exception) {
                if (!$this->canTryAgain($exception->status)) {
                    throw $exception;
                }

                $this->logger->warning("Cannot sign in to Xbox Live, trying again in a minute: "
                    . $exception->getMessage());
            }

            $this->runtime->sleep(self::RETRY_INTERVAL_MILLISECONDS);
        }
    }

    /** Another try does not help when nobody entered the code that was shown, or when the account was refused. */
    private function canTryAgain(TransportStatus $status): bool
    {
        return !$this->isCodeShown && $status !== TransportStatus::AuthFailed
            && $status !== TransportStatus::InvalidArgument;
    }

    private function showCode(string $page, string $code, int $secondsValid): void
    {
        $this->isCodeShown = true;
        $this->logger->notice("To publish this server on Xbox Live, open $page and enter the code $code within "
            . intdiv($secondsValid, self::SECONDS_PER_MINUTE)
            . " minutes. Use an account that you do not play with");
    }

    private function saveToken(#[SensitiveParameter] string $token): void
    {
        if (!$this->tokenFile->write($token)) {
            $this->logger->warning("Cannot save the Xbox sign-in to " . $this->tokenFile->getPath()
                . "; the next start will ask for a code again");
        }
    }

    private function warnSignedOut(): void
    {
        $this->logger->warning("Xbox Live signed the account of this server out");
    }
}
