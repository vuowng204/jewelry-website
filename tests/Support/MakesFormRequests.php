<?php

namespace Tests\Support;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Routing\Redirector;

/**
 * Builds a FormRequest the way the framework would, without routing or a database,
 * so its rules / normalisation helpers can be unit tested.
 */
trait MakesFormRequests
{
    /**
     * @template T of FormRequest
     *
     * @param  class-string<T>  $class
     * @param  array<string, mixed>  $data
     * @return T
     */
    protected function formRequest(string $class, array $data = [], string $method = 'POST'): FormRequest
    {
        $request = $class::create('/', $method, $data);
        $request->setContainer($this->app)->setRedirector($this->app->make(Redirector::class));

        return $request;
    }
}
