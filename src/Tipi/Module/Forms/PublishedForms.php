<?php

declare(strict_types=1);

namespace Tipi\Module\Forms;

use Closure;
use Throwable;
use Tipi\Security\SpamGuard;

final class PublishedForms
{
    private int $position = 0;

    /**
     * @param array<string,mixed> $post
     * @param Closure(string):?FormDefinition $load
     * @param Closure(string,string):bool $send
     */
    public function __construct(
        private readonly int $page,
        private readonly int $version,
        private readonly array $post,
        private readonly Closure $load,
        private readonly Closure $send
    ) {
    }

    public static function forPage(int $page, int $version): self
    {
        return new self(
            $page,
            $version,
            ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' ? $_POST : [],
            static function (string $id): ?FormDefinition {
                $values = \CmsSettingsStore::getValues([$id], 'forms');
                $data = json_decode($values[$id] ?? '', true);
                return is_array($data) ? new FormDefinition($data) : null;
            },
            static function (string $recipient, string $body): bool {
                $sender = \Wind::getInfo('smtp_from') ?: \Wind::getInfo('smtp_mail')
                    ?: \Wind::getInfo('site_email') ?: \Wind::getInfo('nemail') ?: $recipient;
                return (new InquiryMailer($sender))($recipient, $body);
            }
        );
    }

    public function display(string $id): string
    {
        $instance = 'inquiry-' . $this->page . '-' . $id . '-' . ++$this->position;
        try {
            $definition = ($this->load)($id);
            if ($definition === null) {
                return '';
            }
            $context = $instance . ':' . $this->version . ':' . hash('sha256', serialize($definition->data()));
            $result = null;
            if (($this->post['inquiry'] ?? null) === $instance) {
                $result = $definition->form()->submit($this->post, $this->send, $context);
            }
            $token = ($result['sent'] ?? false) ? '' : SpamGuard::issueToken($context)['token'];
            return (new InquiryFormView())->render(
                $definition->form(),
                $instance,
                $token,
                $result,
                $definition->success,
                $definition->button
            );
        } catch (Throwable $exception) {
            error_log('TIPIcms: błąd formularza ' . $id . ' (' . $exception::class . ')');
            return '<p role="alert">Formularz jest chwilowo niedostępny.</p>';
        }
    }
}
