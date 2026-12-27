--TEST--
Functions that do not support a connection opened with OP_PROTOTYPE throw instead of crashing
--EXTENSIONS--
imap
--FILE--
<?php
$prototypeConnection = imap_open('{localhost/imap}', '', '', OP_PROTOTYPE);

$errorMessages = [];
foreach (get_extension_funcs('imap') as $function) {
    $parameters = (new ReflectionFunction($function))->getParameters();
    if (!$parameters || (string) $parameters[0]->getType() !== 'IMAP\Connection') {
        continue;
    }
    $requiredParameters = array_filter($parameters, fn($parameter) => !$parameter->isOptional());
    $arguments = array_fill(0, count($requiredParameters) - 1, 1);
    try {
        $returnValue = $function($prototypeConnection, ...$arguments);
        echo "$function(): ", json_encode($returnValue), "\n";
    } catch (ValueError $e) {
        $errorMessages[] = $e->getMessage();
    }
}
imap_errors();

echo "\nAll other functions:\n", implode("\n", array_unique($errorMessages)), "\n";
?>
--EXPECT--
imap_close(): true
imap_is_open(): true
imap_listscan(): false
imap_scan(): false
imap_scanmailbox(): false
imap_createmailbox(): false
imap_create(): false
imap_renamemailbox(): false
imap_rename(): false
imap_deletemailbox(): false
imap_append(): false
imap_list(): false
imap_listmailbox(): false
imap_getmailboxes(): false

All other functions:
IMAP\Connection was opened with OP_PROTOTYPE and cannot be used with this function
