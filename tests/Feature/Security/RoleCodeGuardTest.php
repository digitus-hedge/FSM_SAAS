<?php

namespace Tests\Feature\Security;

use PHPUnit\Framework\TestCase;

/**
 * Asset-QR-Reporting spec section 12: every role code written in the code is a real one. A misspelled code ("ops_manager")
 * silently matches nobody, so it is caught here by reading the source.
 */
class RoleCodeGuardTest extends TestCase
{
    private const VALID = ['company_admin', 'operations_manager', 'team_lead', 'field_technician', 'front_desk', 'finance', 'client_user', 'client_admin', 'client_viewer'];

    private function files(): array
    {
        $root = dirname(__DIR__, 3);
        $out = [];
        foreach (['app', 'resources/views', 'routes'] as $dir) {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator("$root/$dir", \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) {
                if ($f->isFile() && str_ends_with($f->getFilename(), '.php')) {
                    $out[] = $f->getPathname();
                }
            }
        }

        return $out;
    }

    public function test_every_role_code_in_the_source_is_a_real_one(): void
    {
        $patterns = [
            "/usersWithRole\(\s*'([a-z_]+)'/",
            "/role\??->code\s*[=!]==?\s*'([a-z_]+)'/",
            "/MONEY_ROLES\s*=\s*\[([^\]]*)\]/",
            "/role\??->code,\s*\[([^\]]*)\]/",
            "/whereIn\('code',\s*\[([^\]]*)\]\)/",
        ];
        $bad = [];
        foreach ($this->files() as $file) {
            $src = file_get_contents($file);
            foreach ($patterns as $p) {
                if (preg_match_all($p, $src, $m)) {
                    foreach ($m[1] as $group) {
                        preg_match_all("/'([a-z_]+)'/", str_contains($group, "'") ? $group : "'$group'", $codes);
                        foreach ($codes[1] as $code) {
                            if (! in_array($code, self::VALID, true)) {
                                $bad[] = basename($file) . ": $code";
                            }
                        }
                    }
                }
            }
        }

        $this->assertSame([], array_unique($bad), 'Unknown role codes: ' . implode(', ', array_unique($bad)));
    }

    public function test_no_menu_decision_is_made_on_a_role_display_name(): void
    {
        $bad = [];
        foreach ($this->files() as $file) {
            if (preg_match("/role\??->name\s*[=!]==?\s*'/", file_get_contents($file))) {
                $bad[] = basename($file);
            }
        }
        $this->assertSame([], $bad, 'Compare the role code, not its name: ' . implode(', ', $bad));
    }
}
