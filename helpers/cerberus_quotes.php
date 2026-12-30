<?php

use Blesta\Core\Util\Helpers\Helper;

/**
 * CerberusQuotes helper
 *
 * Splits a ticket message into plain text and quoted (">" prefixed) segments
 */
class CerberusQuotes extends Helper
{
    /**
     * Splits message text into text and quote segments. Quote segments are runs of at least $min_lines
     * lines starting with ">" or "&gt;". A single blank line between quoted lines does not end a run.
     *
     * @param string|null $text The message text
     * @param int $min_lines The minimum number of consecutive quoted lines to treat as a quote (0 disables)
     * @return array A list of segments, each an array containing:
     *  - type "text" or "quote"
     *  - text The segment text (not HTML escaped)
     *  - lines The number of quoted lines (quote segments only)
     */
    public function segments($text, $min_lines = 3): array
    {
        $text = str_replace(["\r\n", "\r"], "\n", (string) $text);

        if ($min_lines < 1) {
            return [['type' => 'text', 'text' => $text]];
        }

        $lines = explode("\n", $text);
        $total = count($lines);
        $segments = [];
        $buffer = [];

        for ($i = 0; $i < $total;) {
            if (!$this->isQuoted($lines[$i])) {
                $buffer[] = $lines[$i++];
                continue;
            }

            $run = [];
            $count = 0;
            for ($j = $i; $j < $total; $j++) {
                if ($this->isQuoted($lines[$j])) {
                    $count++;
                } elseif (
                    !($lines[$j] === '' || trim($lines[$j]) === '') || !isset($lines[$j + 1])
                    || !$this->isQuoted($lines[$j + 1])
                ) {
                    break;
                }
                $run[] = $lines[$j];
            }

            if ($count >= $min_lines) {
                $this->addText($segments, $buffer);
                $buffer = [];
                $segments[] = ['type' => 'quote', 'text' => implode("\n", $run), 'lines' => $count];
            } else {
                $buffer = array_merge($buffer, $run);
            }
            $i = $j;
        }

        $this->addText($segments, $buffer);

        return $segments;
    }

    /**
     * Determines whether a line is quoted
     *
     * @param string $line The line to check
     * @return bool True if the line starts with ">" or "&gt;"
     */
    private function isQuoted($line): bool
    {
        return (bool) preg_match('/^\s*(?:>|&gt;)/i', $line);
    }

    /**
     * Adds buffered lines to the segments as a text segment, if there is anything to show
     *
     * @param array $segments The segments (passed by reference)
     * @param array $buffer The buffered text lines
     */
    private function addText(array &$segments, array $buffer)
    {
        $text = implode("\n", $buffer);

        if (trim($text) !== '') {
            $segments[] = ['type' => 'text', 'text' => $text];
        }
    }
}
