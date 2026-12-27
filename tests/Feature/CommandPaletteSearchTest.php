<?php

use App\Models\Contact;
use App\Models\FinancialAccount;
use App\Models\FinancialCreditCard;
use App\Models\FinancialRecurrence;
use App\Models\FinancialTag;
use App\Models\FinancialTransaction;
use App\Models\SettlementGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
});

it('redirects guests from the command palette search endpoint', function () {
    $this->get(route('command-palette.search', ['q' => 'cafe']))
        ->assertRedirect(route('login'));
});

it('returns empty groups when the search term has fewer than two characters', function () {
    $this->actingAs($this->user)
        ->getJson(route('command-palette.search', ['q' => 'a']))
        ->assertOk()
        ->assertExactJson([
            'groups' => [],
            'unavailable' => false,
        ]);
});

it('searches records across all modules ignoring accents', function () {
    $contact = Contact::factory()->create(['name' => 'João Café']);
    $account = FinancialAccount::factory()->create(['name' => 'Banco Café']);
    $card = FinancialCreditCard::factory()->create([
        'name' => 'Cartão Café',
        'financial_account_id' => $account->id,
    ]);
    $transaction = FinancialTransaction::factory()->create([
        'financial_account_id' => $account->id,
        'description' => 'Padaria Café',
        'type' => 'expense',
    ]);
    $recurrence = FinancialRecurrence::factory()->create([
        'title' => 'Assinatura Café',
        'financial_account_id' => $account->id,
    ]);
    $settlementGroup = SettlementGroup::factory()->create([
        'description' => 'Rateio Café',
    ]);
    $tag = FinancialTag::factory()->create(['name' => 'Café']);

    $response = $this->actingAs($this->user)
        ->getJson(route('command-palette.search', ['q' => 'cafe']))
        ->assertOk()
        ->assertJsonPath('unavailable', false);

    $groups = collect($response->json('groups'))->keyBy('key');

    expect($groups->keys()->all())->toContain(
        'contacts',
        'transactions',
        'accounts',
        'cards',
        'recurrences',
        'settlement-groups',
        'tags',
    );

    expect($groups['contacts']['items'][0]['url'])->toBe(route('contacts.show', $contact));
    expect($groups['transactions']['items'][0]['url'])->toBe(route('financial.transactions.show', $transaction));
    expect($groups['accounts']['items'][0]['url'])->toBe(route('financial.accounts.show', $account));
    expect($groups['cards']['items'][0]['url'])->toBe(route('financial.cards.show', $card));
    expect($groups['recurrences']['items'][0]['url'])->toBe(route('financial.recurrences.show', $recurrence));
    expect($groups['settlement-groups']['items'][0]['url'])->toBe(route('settlements.groups.show', $settlementGroup));
    expect($groups['tags']['items'][0]['url'])->toBe(route('financial.transactions.index', ['tag_id' => $tag->id]));
});

it('renders the custom select component on forms and filter bars', function (string $routeName) {
    $this->actingAs($this->user)
        ->get(route($routeName))
        ->assertSuccessful()
        ->assertSee('data-select-list', false)
        ->assertSee('role="listbox"', false)
        ->assertSee('popover="manual"', false);
})->with([
    'contacts.create',
    'contacts.trashed',
    'financial.transactions.index',
]);

it('renders custom date pickers instead of native date inputs', function () {
    $this->actingAs($this->user)
        ->get(route('contacts.create'))
        ->assertSuccessful()
        ->assertSee('data-date-picker', false)
        ->assertDontSee('type="date"', false);

    $this->actingAs($this->user)
        ->get(route('financial.transactions.index'))
        ->assertSuccessful()
        ->assertSee('data-date-range-picker', false)
        ->assertDontSee('type="date"', false);
});
