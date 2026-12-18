<?php

namespace Tests\Evals;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

/**
 * The base class of every eval.
 *
 * It is deliberately NOT Tests\TestCase: that one fakes the embeddings API in setUp(),
 * which is right for normal tests and wrong for evals, whose whole point is to talk to the real model.
 */
abstract class EvalTestCase extends BaseTestCase {}
