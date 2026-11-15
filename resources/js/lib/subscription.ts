/**
 * Remembers this browser's last signup so the form can show it again after a
 * reload. Only a hint: the provider is the record, and nothing checks it.
 */
export type SubscriptionState = 'pending' | 'subscribed';

export interface RememberedSubscription {
    state: SubscriptionState;
    email: string;
}

const KEY = 'newsletter';

/**
 * Resolved inside each helper's try: blocked storage can throw on the read
 * itself, and SSR has no `localStorage` at all.
 */
function browserStorage(): Storage | undefined {
    return globalThis.localStorage;
}

export function remember(
    state: SubscriptionState,
    email: string,
    storage?: Storage,
): void {
    try {
        (storage ?? browserStorage())?.setItem(
            KEY,
            JSON.stringify({ state, email }),
        );
    } catch {
        // Private mode or full quota: the form still works, it just forgets.
    }
}

export function recall(storage?: Storage): RememberedSubscription | null {
    try {
        const value: unknown = JSON.parse(
            (storage ?? browserStorage())?.getItem(KEY) ?? 'null',
        );

        if (
            typeof value === 'object' &&
            value !== null &&
            'state' in value &&
            'email' in value &&
            (value.state === 'pending' || value.state === 'subscribed') &&
            typeof value.email === 'string'
        ) {
            return { state: value.state, email: value.email };
        }
    } catch {
        // Unreadable: treat as nothing stored.
    }

    return null;
}

export function forget(storage?: Storage): void {
    try {
        (storage ?? browserStorage())?.removeItem(KEY);
    } catch {
        // Same as remember().
    }
}

/**
 * After the form posts: a confirmation email leaves the visitor where they
 * were, so remember it as pending. A direct subscribe or a failure lands on
 * the Status page instead, which records the real outcome itself.
 */
export function afterSubmit(
    landedOn: string,
    email: string,
    storage?: Storage,
): RememberedSubscription | null {
    if (landedOn === 'Newsletter::Status') {
        return null;
    }

    remember('pending', email, storage);

    return { state: 'pending', email };
}
