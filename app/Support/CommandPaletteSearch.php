<?php

namespace App\Support;

use App\Models\Contact;
use App\Models\FinancialAccount;
use App\Models\FinancialCreditCard;
use App\Models\FinancialRecurrence;
use App\Models\FinancialTag;
use App\Models\FinancialTransaction;
use App\Models\SettlementGroup;
use Throwable;

class CommandPaletteSearch
{
    /**
     * Search records across James modules for the command palette.
     *
     * @return array{
     *     groups: list<array{
     *         key: string,
     *         label: string,
     *         items: list<array{id: string, title: string, subtitle: ?string, badge: string, url: string}>
     *     }>,
     *     unavailable: bool
     * }
     */
    public function search(string $term): array
    {
        $term = trim($term);

        if (mb_strlen($term) < 2) {
            return [
                'groups' => [],
                'unavailable' => false,
            ];
        }

        try {
            $groups = array_filter([
                $this->searchContacts($term),
                $this->searchTransactions($term),
                $this->searchAccounts($term),
                $this->searchCards($term),
                $this->searchRecurrences($term),
                $this->searchSettlementGroups($term),
                $this->searchTags($term),
            ]);

            return [
                'groups' => array_values($groups),
                'unavailable' => false,
            ];
        } catch (Throwable) {
            return [
                'groups' => [],
                'unavailable' => true,
            ];
        }
    }

    /**
     * @return array{key: string, label: string, items: list<array{id: string, title: string, subtitle: ?string, badge: string, url: string}>}|null
     */
    private function searchContacts(string $term): ?array
    {
        $items = Contact::query()
            ->search($term, ['name', 'relationship_category'])
            ->limit(5)
            ->get()
            ->map(fn (Contact $contact): array => [
                'id' => "contact-{$contact->id}",
                'title' => $contact->name,
                'subtitle' => $contact->relationship_category ?: null,
                'badge' => 'Contato',
                'url' => route('contacts.show', $contact),
            ])
            ->all();

        return $this->makeGroup('contacts', 'Contatos', $items);
    }

    /**
     * @return array{key: string, label: string, items: list<array{id: string, title: string, subtitle: ?string, badge: string, url: string}>}|null
     */
    private function searchTransactions(string $term): ?array
    {
        $items = FinancialTransaction::query()
            ->search($term, 'description')
            ->latest('date')
            ->limit(5)
            ->get()
            ->map(fn (FinancialTransaction $transaction): array => [
                'id' => "transaction-{$transaction->id}",
                'title' => $transaction->description,
                'subtitle' => trim(($transaction->date?->format('d/m/Y') ?? '').' · '.$this->formatCurrency((float) $transaction->amount), ' ·'),
                'badge' => $transaction->type === 'income' ? 'Receita' : 'Despesa',
                'url' => route('financial.transactions.show', $transaction),
            ])
            ->all();

        return $this->makeGroup('transactions', 'Transações', $items);
    }

    /**
     * @return array{key: string, label: string, items: list<array{id: string, title: string, subtitle: ?string, badge: string, url: string}>}|null
     */
    private function searchAccounts(string $term): ?array
    {
        $items = FinancialAccount::query()
            ->search($term, 'name')
            ->limit(5)
            ->get()
            ->map(fn (FinancialAccount $account): array => [
                'id' => "account-{$account->id}",
                'title' => $account->name,
                'subtitle' => $account->type?->label(),
                'badge' => 'Conta',
                'url' => route('financial.accounts.show', $account),
            ])
            ->all();

        return $this->makeGroup('accounts', 'Contas', $items);
    }

    /**
     * @return array{key: string, label: string, items: list<array{id: string, title: string, subtitle: ?string, badge: string, url: string}>}|null
     */
    private function searchCards(string $term): ?array
    {
        $items = FinancialCreditCard::query()
            ->search($term, 'name')
            ->limit(5)
            ->get()
            ->map(fn (FinancialCreditCard $card): array => [
                'id' => "card-{$card->id}",
                'title' => $card->name,
                'subtitle' => "Vence dia {$card->due_day}",
                'badge' => 'Cartão',
                'url' => route('financial.cards.show', $card),
            ])
            ->all();

        return $this->makeGroup('cards', 'Cartões', $items);
    }

    /**
     * @return array{key: string, label: string, items: list<array{id: string, title: string, subtitle: ?string, badge: string, url: string}>}|null
     */
    private function searchRecurrences(string $term): ?array
    {
        $items = FinancialRecurrence::query()
            ->search($term, 'title')
            ->limit(5)
            ->get()
            ->map(fn (FinancialRecurrence $recurrence): array => [
                'id' => "recurrence-{$recurrence->id}",
                'title' => $recurrence->title,
                'subtitle' => $this->formatCurrency((float) $recurrence->amount),
                'badge' => 'Recorrência',
                'url' => route('financial.recurrences.show', $recurrence),
            ])
            ->all();

        return $this->makeGroup('recurrences', 'Recorrências', $items);
    }

    /**
     * @return array{key: string, label: string, items: list<array{id: string, title: string, subtitle: ?string, badge: string, url: string}>}|null
     */
    private function searchSettlementGroups(string $term): ?array
    {
        $items = SettlementGroup::query()
            ->whereRaw('unaccent(description) ILIKE unaccent(?)', ["%{$term}%"])
            ->latest('date')
            ->limit(5)
            ->get()
            ->map(fn (SettlementGroup $group): array => [
                'id' => "settlement-group-{$group->id}",
                'title' => $group->description,
                'subtitle' => trim(($group->date?->format('d/m/Y') ?? '').' · '.$this->formatCurrency((float) $group->total_amount), ' ·'),
                'badge' => 'Rateio',
                'url' => route('settlements.groups.show', $group),
            ])
            ->all();

        return $this->makeGroup('settlement-groups', 'Contas Divididas', $items);
    }

    /**
     * @return array{key: string, label: string, items: list<array{id: string, title: string, subtitle: ?string, badge: string, url: string}>}|null
     */
    private function searchTags(string $term): ?array
    {
        $items = FinancialTag::query()
            ->search($term, 'name')
            ->limit(5)
            ->get()
            ->map(fn (FinancialTag $tag): array => [
                'id' => "tag-{$tag->id}",
                'title' => $tag->name,
                'subtitle' => 'Filtrar transações com esta tag',
                'badge' => 'Tag',
                'url' => route('financial.transactions.index', ['tag_id' => $tag->id]),
            ])
            ->all();

        return $this->makeGroup('tags', 'Tags', $items);
    }

    /**
     * @param  list<array{id: string, title: string, subtitle: ?string, badge: string, url: string}>  $items
     * @return array{key: string, label: string, items: list<array{id: string, title: string, subtitle: ?string, badge: string, url: string}>}|null
     */
    private function makeGroup(string $key, string $label, array $items): ?array
    {
        if ($items === []) {
            return null;
        }

        return [
            'key' => $key,
            'label' => $label,
            'items' => $items,
        ];
    }

    private function formatCurrency(float $amount): string
    {
        return 'R$ '.number_format($amount, 2, ',', '.');
    }
}
