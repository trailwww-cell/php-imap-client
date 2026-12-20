<?php
namespace SSilence\ImapClient;

/**
 * Class IncomingMessageAttachment for all incoming message attachments.
 */
class IncomingMessageAttachment {
    /**
     * Name current attachment.
     *
     * @var string
     */
    public $name;

    /**
     * Body current attachment.
     *
     * @var string
     */
    public $body;

    /**
     * Incoming object.
     *
     * Incoming SSilence\ImapClient\Section object
     *
     * @var Section
     */
    private $_incomingObject;

    /**
     * The constructor.
     *
     * Set $this->name and $this->body
     *
     * @param Section $incomingObject
     *
     * @return IncomingMessageAttachment
     */
    public function __construct(Section $incomingObject) {
        $this->_incomingObject = $incomingObject;
        $this->getName();
        $this->getBody();
    }

    /**
     * Returns the name of the attachment along with file extension.
     *
     * @return string
     */
    protected function getName() {
        $structure = $this->_incomingObject->structure;
        if (!empty($structure->ifdparameters)) {
            $this->name = $this->readNameParameter($structure->dparameters, 'filename');
        }
        if (($this->name === null || $this->name === '') && !empty($structure->ifparameters)) {
            $this->name = $this->readNameParameter($structure->parameters, 'name') ?? $this->name;
        }
    }

    private function readNameParameter(array $parameters, string $key): ?string {
        $ordinary = null;
        $extended = null;
        foreach ($parameters as $param) {
            $attribute = strtolower($param->attribute);
            if ($attribute === $key) {
                $ordinary = $param->value;
                if ($ordinary !== '') {
                    return $ordinary;
                }
            }
            // RFC 2231 single-part UTF-8 filename, with optional language.
            if ($attribute === $key . '*' && preg_match("/^utf-8'[^']*'(.+)$/i", $param->value, $matches)) {
                $name = rawurldecode($matches[1]);
                if (preg_match('~^[^/\\\\:\x00-\x1f]+$~uD', $name) && $name !== '.' && $name !== '..') {
                    $extended = $name;
                }
            }
        }
        return $extended ?? $ordinary;
    }

    /**
     * Returns the body of the e-mail.
     *
     * @return string
     */
    protected function getBody() {
        $this->body = $this->_incomingObject->body;
    }
}
