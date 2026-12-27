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

namespace BetterAltay\Thread\ClassLoading;

use PhpToken;

use function count;
use function dirname;
use function strlen;
use function substr;
use function var_export;

use const T_CLASS;
use const T_CURLY_OPEN;
use const T_DIR;
use const T_DOLLAR_OPEN_CURLY_BRACES;
use const T_FILE;
use const T_NAMESPACE;
use const T_NEW;
use const T_READONLY;
use const T_USE;

/** Finds an anonymous class in the source of a file. Each parser finds one. */
final class AnonymousClassParser
{
    // The id of a token with a single character is its code. Its text is not enough: a string can have the same one.
    private const int TOKEN_OPEN_PARENTHESIS = 0x28;
    private const int TOKEN_CLOSE_PARENTHESIS = 0x29;
    private const int TOKEN_CLOSE_BRACKET = 0x5d;
    private const int TOKEN_OPEN_BRACE = 0x7b;
    private const int TOKEN_CLOSE_BRACE = 0x7d;

    /** @var list<PhpToken> Those that are not spaces or comments */
    private array $tokens = [];
    private int $position = 0;
    private int $depth = 0;

    private string $namespace = "";
    private string $imports = "";
    /** Imports are outside every brace, except those of a namespace. */
    private int $importDepth = 0;

    public function __construct(private readonly string $source, private readonly string $file)
    {
        foreach (PhpToken::tokenize($source) as $token) {
            if (!$token->isIgnorable()) {
                $this->tokens[] = $token;
            }
        }
    }

    /**
     * @throws ClassLoadingException when that line has none
     */
    public function parse(int $line): AnonymousClassSource
    {
        $count = count($this->tokens);
        while ($this->position < $count) {
            if ($this->isAnonymousClass($line)) {
                $this->position++;
                $this->skipArguments();

                return new AnonymousClassSource($this->namespace, $this->imports, $this->readBody());
            }

            $this->readContext();
            $this->position++;
        }

        throw new ClassLoadingException("Anonymous class not found at " . $this->file . ":$line");
    }

    private function isAnonymousClass(int $line): bool
    {
        $token = $this->tokens[$this->position];

        return $token->is(T_CLASS) && $token->line === $line && $this->position > 0
            && $this->tokens[$this->position - 1]->is([T_NEW, T_READONLY, self::TOKEN_CLOSE_BRACKET]);
    }

    /** Takes note of what the current token means for a class that comes later. */
    private function readContext(): void
    {
        $token = $this->tokens[$this->position];
        if ($token->is(T_NAMESPACE)) {
            $this->readNamespace();
        } elseif ($token->is(T_USE) && $this->depth === $this->importDepth
            && !$this->tokens[$this->position + 1]->is(self::TOKEN_OPEN_PARENTHESIS)) {
            $this->readImport();
        } else {
            $this->depth += self::getDepthChange($token);
        }
    }

    private function readNamespace(): void
    {
        $next = $this->tokens[$this->position + 1];
        $this->namespace = "";
        if (!$next->is(self::TOKEN_OPEN_BRACE)) {
            $this->namespace = $next->text;
            $next = $this->tokens[$this->position + 2];
        }

        $this->importDepth = $next->is(self::TOKEN_OPEN_BRACE) ? 1 : 0;
        $this->imports = "";
    }

    private function readImport(): void
    {
        $start = $this->tokens[$this->position]->pos;
        while ($this->tokens[$this->position]->text !== ";") {
            $this->position++;
        }

        $this->imports .= substr($this->source, $start, $this->tokens[$this->position]->pos + 1 - $start) . "\n";
    }

    /** Skips the arguments for the constructor, which the object does not need any more. */
    private function skipArguments(): void
    {
        if (!$this->tokens[$this->position]->is(self::TOKEN_OPEN_PARENTHESIS)) {
            return;
        }

        $depth = 0;
        do {
            $depth += match ($this->tokens[$this->position]->id) {
                self::TOKEN_OPEN_PARENTHESIS => 1,
                self::TOKEN_CLOSE_PARENTHESIS => -1,
                default => 0,
            };
            $this->position++;
        } while ($depth > 0);
    }

    /** Returns the source from "extends" to the end of the class, with the path of the file where it asks for it. */
    private function readBody(): string
    {
        $body = "";
        $start = $this->tokens[$this->position]->pos;
        $depth = 0;
        $count = count($this->tokens);
        while ($this->position < $count) {
            $token = $this->tokens[$this->position++];
            if ($token->is([T_FILE, T_DIR])) {
                $path = $token->is(T_FILE) ? $this->file : dirname($this->file);
                $body .= substr($this->source, $start, $token->pos - $start) . var_export($path, true);
                $start = $token->pos + strlen($token->text);
            }

            $depth += self::getDepthChange($token);
            if ($depth === 0 && $token->is(self::TOKEN_CLOSE_BRACE)) {
                return $body . substr($this->source, $start, $token->pos + 1 - $start);
            }
        }

        throw new ClassLoadingException("Unfinished anonymous class in " . $this->file);
    }

    private static function getDepthChange(PhpToken $token): int
    {
        return match ($token->id) {
            self::TOKEN_OPEN_BRACE, T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES => 1,
            self::TOKEN_CLOSE_BRACE => -1,
            default => 0,
        };
    }
}
