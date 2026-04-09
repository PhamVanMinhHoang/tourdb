<?php

namespace Vietiso\Core\Pipeline;

use Closure;
use Vietiso\Core\App;

class Pipeline
{
    protected mixed $passable;

    protected array $pipes = [];

    protected Closure $next;
    
    protected $destination;

    protected int $currentStack;

    protected string $method = 'handle';

    public function __construct()
    {
        $this->next = function (mixed $passable): mixed {
            $this->currentStack++;
            if (isset($this->pipes[$this->currentStack])) {
                $concrete = $this->pipes[$this->currentStack];
                if (is_string($concrete)) {
                    $concrete = App::make($concrete);
                }
                return $concrete->{$this->method}($passable, $this->next);
            }

            $destination = $this->destination;
            return $destination($passable, $this->next);
        };
    }

    /**
     * Set the object being sent through the pipeline.
     */
    public function send(mixed $passable): static
    {
        $this->passable = $passable;
        return $this;
    }

    /**
     * Set the array of pipes.
     */
    public function through(array $pipes): static
    {
        $this->pipes = $pipes;
        return $this;
    }

    /**
     * Push additional pipes onto the pipeline.
     */
    public function pipe(array $pipes): static
    {
        foreach ($pipes as $pipe) {
            $this->pipes[] = $pipe;
        }
        return $this;
    }

    /**
     * Set the method to call on the pipes.
     */
    public function via(string $method): static
    {
        $this->method = $method;
        return $this;
    }

    /**
     * Run the pipeline with a final destination callback.
     */
    public function then(callable $destination): mixed
    {
        $this->currentStack = -1;
        $this->destination = $destination;
        $next = $this->next;
        return $next($this->passable, $next);
    }

    /**
     * Run the pipeline and return the result.
     */
    public function thenReturn(): mixed
    {
        return $this->then(fn($passable) => $passable);
    }
}