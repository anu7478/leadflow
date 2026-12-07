<?php
declare(strict_types=1);

namespace LeadFlow;

/**
 * Drafts follow-up emails for a lead.
 *
 * If AI_API_KEY is set, calls any OpenAI-compatible chat completions endpoint
 * (OpenAI, OpenRouter, Groq, a local Ollama server, ...). Without a key it falls
 * back to a stage-aware template, so the demo works offline.
 */
final class Ai
{
    public static function followUp(array $lead, string $tone = 'friendly'): array
    {
        $key = getenv('AI_API_KEY') ?: '';
        if ($key !== '') {
            try {
                return ['source' => 'ai', 'text' => self::callApi($lead, $tone, $key)];
            } catch (\Throwable $e) {
                // fall through to template so the user still gets a draft
            }
        }
        return ['source' => 'template', 'text' => self::template($lead, $tone)];
    }

    private static function callApi(array $lead, string $tone, string $key): string
    {
        $url = rtrim(getenv('AI_BASE_URL') ?: 'https://api.openai.com/v1', '/') . '/chat/completions';
        $model = getenv('AI_MODEL') ?: 'gpt-4o-mini';
        $prompt = sprintf(
            "Write a short %s follow-up email (under 120 words) from a freelance developer to %s at %s.\n"
            . "Their need: %s. Pipeline stage: %s. End with one clear next step. No subject line.",
            $tone, $lead['name'], $lead['company'] ?: 'their company', $lead['need'], $lead['stage']
        );
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $key],
            CURLOPT_POSTFIELDS => json_encode([
                'model' => $model,
                'messages' => [['role' => 'user', 'content' => $prompt]],
                'temperature' => 0.7,
            ]),
        ]);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($res === false || $code >= 400) {
            throw new \RuntimeException('AI request failed');
        }
        $text = json_decode((string) $res, true)['choices'][0]['message']['content'] ?? '';
        if ($text === '') {
            throw new \RuntimeException('Empty AI response');
        }
        return trim($text);
    }

    private static function template(array $lead, string $tone): string
    {
        $first = explode(' ', $lead['name'])[0];
        $hi = $tone === 'formal' ? "Dear {$first}," : "Hi {$first},";
        $need = lcfirst($lead['need'] ?: 'your project');
        $body = match ($lead['stage']) {
            'new' => "Thanks for reaching out about the {$need}. I've built similar systems and would love to understand your goals in more detail.\n\nCould we do a quick 15-minute call this week? I'll share a rough plan and timeline right after.",
            'contacted' => "Following up on our chat about the {$need}. I've sketched out the main screens and a simple feature list for a first version.\n\nShall I send it over so you can review before we finalise scope?",
            'proposal' => "Just checking whether you had a chance to review the proposal for the {$need}. Happy to adjust scope or split it into phases to fit your budget.\n\nWould a short call on Thursday or Friday work to close any open questions?",
            'won' => "Excited to get started on the {$need}! I'll share a project board and the first milestone date by tomorrow.\n\nPlease send any logins, brand assets or content you already have.",
            default => "Thanks again for considering me for the {$need}. If your plans change or you need help later, I'd be glad to support.\n\nWishing {$lead['company']} all the best.",
        };
        $sign = $tone === 'formal' ? "Kind regards,\nAnnapurna" : "Best,\nAnu";
        return "{$hi}\n\n{$body}\n\n{$sign}";
    }
}
