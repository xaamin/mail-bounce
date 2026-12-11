<?php

namespace Xaamin\MailBounce\Message;

/**
 * Case-insensitive access to a parsed header block.
 */
final class Headers
{
    /**
     * @param array<string, mixed> $values
     */
    public function __construct(private readonly array $values = [])
    {
    }

    /**
     * @param string|list<string> $content
     */
    public static function parse(string|array $content): self
    {
        return new self(HeaderParser::parseWithContentType($content));
    }

    public function has(string $name): bool
    {
        return isset($this->values[HeaderParser::key($name)]);
    }

    /**
     * Value of a header. Repeated headers are joined with "|"; Content-Type
     * returns only the media type (see contentType()).
     */
    public function get(string $name, ?string $default = null): ?string
    {
        $value = $this->values[HeaderParser::key($name)] ?? null;

        if (is_array($value)) {
            $value = $value['type'] ?? implode('|', $value);
        }

        return $value ?? $default;
    }

    /**
     * Lowercase media type, e.g. "multipart/report".
     */
    public function contentType(): ?string
    {
        return $this->contentTypeParameter('type');
    }

    /**
     * A Content-Type parameter such as "boundary" or "report-type".
     */
    public function contentTypeParameter(string $name): ?string
    {
        $contentType = $this->values['Content-type'] ?? null;

        return is_array($contentType) ? ($contentType[strtolower($name)] ?? null) : null;
    }

    public function subject(): string
    {
        return (string) $this->get('Subject', '');
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return $this->values;
    }
}
