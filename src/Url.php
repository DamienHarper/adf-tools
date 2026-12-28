<?php

declare(strict_types=1);

namespace DH\Adf;

/**
 * Checks the URLs of the links and of the images, imported or exported.
 *
 * @internal
 */
final class Url
{
    /**
     * Allowed schemes: the ones the Atlassian editor allows. A URL without scheme (relative, anchor) is allowed too.
     *
     * @see https://unpkg.com/@atlaskit/adf-schema/dist/esm/utils/is-safe-url.js
     */
    private const array SAFE_SCHEMES = [
        'http', 'https', 'ftp', 'ftps', 'gopher', 'integrity', 'file', 'smb', 'dynamicsnav', 'jamfselfservice', 'mailto',
        'skype', 'callto', 'facetime', 'git', 'irc', 'irc6', 'news', 'nntp', 'feed', 'cvs', 'svn', 'mvn', 'ssh', 'scp',
        'sftp', 'itms', 'notes', 'hipchat', 'sourcetree', 'urn', 'tel', 'xmpp', 'telnet', 'vnc', 'rdp', 'whatsapp',
        'slack', 'sip', 'sips', 'magnet',
    ];

    /**
     * Tells whether a URL can be used: a "javascript:" URL, for example, would run a script.
     */
    public static function isSafe(string $url): bool
    {
        // browsers ignore the control characters and the spaces around and inside the scheme
        $url = (string) preg_replace('/[\x00-\x20]+/', '', $url);

        if (1 !== preg_match('/^([^\/?#:]*):/', $url, $matches)) {
            return true;
        }

        return \in_array(mb_strtolower($matches[1]), self::SAFE_SCHEMES, true);
    }
}
