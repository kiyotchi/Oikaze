<?php

declare(strict_types=1);

namespace Oikaze\Ai;

/**
 * AI integration component: driver selection, prompt helpers and the
 * safe DB context tool. Apps use it via the DI container.
 */
final class AiComponent
{
    public ?AiDriver $resolvedDriver = null;

    public function __construct(
        private readonly ?\Oikaze\Di\Container $container = null,
        public string $driver = 'echo',
        public string $provider = 'anthropic',
        public string $model = 'claude-sonnet-5-5',
        public string $apiKey = '',
        public ?DbQueryTool $dbTool = null,
        public ?string $systemPrompt = null,
    ) {
    }

    public function resolve(): AiDriver
    {
        if ($this->resolvedDriver instanceof AiDriver) {
            return $this->resolvedDriver;
        }

        $this->resolvedDriver = match ($this->driver) {
            'echo' => new EchoDriver(),
            'neuron' => new NeuronDriver(
                provider: $this->provider,
                apiKey: $this->apiKey,
                model: $this->model,
            ),
            default => $this->customDriver($this->driver),
        };

        return $this->resolvedDriver;
    }

    private function customDriver(string $driverClass): AiDriver
    {
        if (!class_exists($driverClass)) {
            throw new \Oikaze\Base\InvalidConfigException("AI driver \"$driverClass\" is not loadable.");
        }

        if (is_subclass_of($driverClass, AiDriver::class)) {
            return $this->container !== null
                ? $this->container->get($driverClass)
                : new $driverClass();
        }

        if (is_subclass_of($driverClass, \NeuronAI\Agent\Agent::class)) {
            return new NeuronDriver(agent: $this->buildAgent($driverClass));
        }

        throw new \Oikaze\Base\InvalidConfigException(
            "AI driver \"$driverClass\" must implement AiDriver or extend NeuronAI's Agent.",
        );
    }

    private function buildAgent(string $agentClass): \NeuronAI\Agent\Agent
    {
        return $this->container !== null ? $this->container->get($agentClass) : new $agentClass();
    }

    /**
     * Blocking chat: string input → [user message].
     *
     * @param string|list<ChatMessage> $input
     * @param list<ChatMessage> $history
     */
    public function chat(string|array $input, array $history = []): string
    {
        return $this->resolve()->complete($this->messages($input, $history));
    }

    /**
     * Streaming chat: yields text chunks.
     *
     * @param string|list<ChatMessage> $input
     * @param list<ChatMessage> $history
     * @return \Generator<int, string>
     */
    public function streamChat(string|array $input, array $history = []): \Generator
    {
        yield from $this->resolve()->stream($this->messages($input, $history));
    }

    /**
     * @param string|list<ChatMessage> $input
     * @param list<ChatMessage> $history
     * @return list<ChatMessage>
     */
    private function messages(string|array $input, array $history): array
    {
        $messages = [];

        if ($this->systemPrompt !== null) {
            $messages[] = ChatMessage::system($this->systemPrompt);
        }

        foreach ($history as $message) {
            if ($message instanceof ChatMessage) {
                $messages[] = $message;
            }
        }

        if (is_string($input)) {
            $messages[] = ChatMessage::user($input);
        } else {
            foreach ($input as $message) {
                if ($message instanceof ChatMessage) {
                    $messages[] = $message;
                }
            }
        }

        return $messages;
    }
}
