<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\Session;

/**
 * Zpomalení hádání hesla: po 5 neúspěšných pokusech se přihlášení na minutu zablokuje.
 *
 * Počítadlo je v session, takže chrání před běžným zkoušením hesel v prohlížeči.
 * V produkci by se pokusy evidovaly v databázi podle IP adresy a uživatele.
 */
final class LoginThrottle
{
    private const SESSION_KEY = 'login_throttle';
    private const MAX_ATTEMPTS = 5;
    private const LOCK_SECONDS = 60;

    public function __construct(private readonly Session $session)
    {
    }

    /**
     * Kolik sekund zbývá do odblokování (0 = přihlášení je povolené).
     */
    public function secondsUntilUnlock(): int
    {
        return max(0, $this->state()['locked_until'] - time());
    }

    public function registerFailure(): void
    {
        $state = $this->state();
        $state['failures']++;

        if ($state['failures'] >= self::MAX_ATTEMPTS) {
            $state = ['failures' => 0, 'locked_until' => time() + self::LOCK_SECONDS];
        }

        $this->session->set(self::SESSION_KEY, $state);
    }

    public function clear(): void
    {
        $this->session->remove(self::SESSION_KEY);
    }

    /**
     * @return array{failures: int, locked_until: int}
     */
    private function state(): array
    {
        return $this->session->get(self::SESSION_KEY, ['failures' => 0, 'locked_until' => 0]);
    }
}
