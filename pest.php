<?php

declare(strict_types=1);

use Kozmonos\VertexAi\Tests\TestCase;

require __DIR__.'/tests/Support/helpers.php';

pest()->extend(TestCase::class)->in('Unit');
