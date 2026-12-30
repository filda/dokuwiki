<?php

namespace dokuwiki\Auth;

/**
 * Reads the ACL file
 */
class AclFile
{
    public function __construct(private readonly string $file)
    {
    }

    /**
     * Read the rules and replace the wildcards %USER% and %GROUP%
     *
     * A rule with %USER% needs a user, a rule with %GROUP% is repeated for every group.
     *
     * @param string|null $user null for an anonymous user
     * @param array<string|int> $groups
     * @return string[] the page or namespace, a tab and the rest of the rule
     */
    public function getRules(?string $user, array $groups): array
    {
        if (!is_readable($this->file)) {
            return [];
        }

        $rules = [];
        foreach (file($this->file) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') {
                continue;
            }
            [$id, $rest] = array_pad(preg_split('/[ \t]+/', $line, 2) ?: [], 2, '');

            if (str_contains($line, '%USER%')) {
                if ($user === null) {
                    continue;
                }
                $id = str_replace('%USER%', cleanID($user), $id);
                $rest = str_replace('%USER%', NameEncoder::encode($user), $rest);
            }

            if (str_contains($line, '%GROUP%')) {
                foreach ($groups as $group) {
                    $group = (string)$group;
                    $rules[] = str_replace('%GROUP%', cleanID($group), $id) . "\t"
                        . str_replace('%GROUP%', '@' . NameEncoder::encode($group), $rest);
                }
            } else {
                $rules[] = "$id\t$rest";
            }
        }

        return $rules;
    }
}
