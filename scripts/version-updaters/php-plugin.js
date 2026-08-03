/**
 * commit-and-tag-version updater for emailchef.php:
 * keeps the plugin header "Version:" in sync.
 */

const HEADER_RE = /(\* Version:\s+)([0-9.]+)/;

module.exports.readVersion = function (contents) {
    const match = contents.match(HEADER_RE);
    if (!match) {
        throw new Error('Version header not found in emailchef.php');
    }
    return match[2];
};

module.exports.writeVersion = function (contents, version) {
    return contents.replace(HEADER_RE, `$1${version}`);
};
