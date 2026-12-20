<?php

declare(strict_types=1);

namespace Oikaze\Ai;

use NeuronAI\Agent\Agent;
use NeuronAI\Chat\Messages\Stream\Chunks\TextChunk;
use NeuronAI\Chat\Messages\UserMessage;
use NeuronAI\Providers\AIProviderInterface;
use NeuronAI\Providers\Anthropic\Anthropic;
use NeuronAI\Providers\OpenAI\OpenAI;

/**
 * NeuronAI-backed driver. The agent/provider is built from the AiComponent
 * configuration; apps may subclass Agent instead and pass it through the
 * container (`AiComponent::driver('app\\ai\\MyAgent')` when it extends Agent).
 */
final class NeuronDriver implements AiDriver
{
    public function __construct(
        public ?Agent $agent = null,
        public string $provider = 'anthropic',
        public string $apiKey = '',
        public string $model = 'claude-sonnet-5-5',
    ) {
    }

    /**
     * Builds the NeuronAI agent lazily (only when actually used).
     */
    public function agent(): Agent
    {
        if ($this->agent === null) {
            $this->agent = $this->buildAgent();
        }

        return $this->agent;
    }

    private function buildAgent(): Agent
    {
        if ($this->apiKey === '') {
            throw new \Oikaze\Base\InvalidConfigException(
                'AiComponent requires an apiKey (or an injected agent) for the neuron driver. ' .
                'Set it from an env variable, never in committed config.',
            );
        }

        return new class ($this->keyAndProvider()) extends Agent {
            public function __construct(private readonly ?AIProviderInterface $injectedProvider)
            {
            }

            protected function provider(): AIProviderInterface
            {
                if ($this->injectedProvider === null) {
                    throw new \Oikaze\Base\InvalidConfigException('Provider missing.');
                }

                return $this->injectedProvider;
            }
        };
    }

    private function keyAndProvider(): AIProviderInterface
    {
        return match (strtolower($this->provider)) {
            'anthropic', 'claude', 'claude-sonnet-5-5' => new Anthropic($this->apiKey, $this->model),
            'openai', => new OpenAI($this->apiKey, $this->model),
            default => throw new \Oikaze\Base\InvalidConfigException(
                "Unsupported AI provider \"{$this->provider}\" (anthropic|openai).",
            ),
        };
    }

    public function complete(array $messages): string
    {
        $state = $this->agent()->chat($this->toNeuronMessages($messages));

        return (string) ($state->getMessage()?->getContent() ?? '');
    }

    public function stream(array $messages): \Generator
    {
        foreach ($this->agent()->stream($this->toNeuronMessages($messages)) as $chunk) {
            if ($chunk instanceof TextChunk) {
                yield $chunk->content;
            } elseif (is_object($chunk) && property_exists($chunk, 'content') && is_string($chunk->content)) {
                yield $chunk->content;
            }
        }
    }

    /**
     * @param list<ChatMessage> $messages
     * @return list<UserMessage>
     */
    private function toNeuronMessages(array $messages): array
    {
        $converted = [];
        foreach ($messages as $message) {
            if (!$message instanceof ChatMessage) {
                continue;
            }
            $converted[] = UserMessage::make($message->content);
        }

        return $converted;
    }
}
