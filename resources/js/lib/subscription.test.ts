import { beforeEach, describe, expect, it } from 'vitest';
import { afterSubmit, forget, recall, remember } from './subscription';

/** Minimal Storage: the unit tests run in Node, without a browser. */
function memoryStorage(): Storage {
    const items = new Map<string, string>();

    return {
        get length() {
            return items.size;
        },
        clear: () => items.clear(),
        getItem: (key) => items.get(key) ?? null,
        key: (index) => [...items.keys()][index] ?? null,
        removeItem: (key) => void items.delete(key),
        setItem: (key, value) => void items.set(key, String(value)),
    };
}

describe('subscription memory', () => {
    let storage: Storage;

    beforeEach(() => {
        storage = memoryStorage();
    });

    it('recalls what was remembered', () => {
        remember('pending', 'ada@example.com', storage);

        expect(recall(storage)).toEqual({
            state: 'pending',
            email: 'ada@example.com',
        });
    });

    it('a later state replaces an earlier one', () => {
        remember('pending', 'ada@example.com', storage);
        remember('subscribed', 'ada@example.com', storage);

        expect(recall(storage)?.state).toBe('subscribed');
    });

    it('forgets', () => {
        remember('subscribed', 'ada@example.com', storage);
        forget(storage);

        expect(recall(storage)).toBeNull();
    });

    it.each([
        ['nothing stored', null],
        ['not JSON', '{oops'],
        ['wrong shape', JSON.stringify({ state: 'hacked', email: 1 })],
    ])('recalls nothing from %s', (_case, raw) => {
        if (raw !== null) {
            storage.setItem('newsletter', raw);
        }

        expect(recall(storage)).toBeNull();
    });

    /** Private mode or a full quota throws on write: the form must still work. */
    it('ignores storage that throws', () => {
        const broken = {
            ...memoryStorage(),
            setItem: () => {
                throw new Error('QuotaExceededError');
            },
            getItem: () => {
                throw new Error('SecurityError');
            },
        };

        expect(() =>
            remember('pending', 'ada@example.com', broken),
        ).not.toThrow();
        expect(recall(broken)).toBeNull();
    });

    /** Some browsers throw on merely reading `localStorage` when storage is blocked. */
    it('survives a localStorage getter that throws', () => {
        const descriptor = Object.getOwnPropertyDescriptor(
            globalThis,
            'localStorage',
        );
        Object.defineProperty(globalThis, 'localStorage', {
            configurable: true,
            get() {
                throw new Error('SecurityError');
            },
        });

        try {
            expect(() => remember('pending', 'ada@example.com')).not.toThrow();
            expect(recall()).toBeNull();
            expect(() => forget()).not.toThrow();
        } finally {
            if (descriptor) {
                Object.defineProperty(globalThis, 'localStorage', descriptor);
            } else {
                delete (globalThis as { localStorage?: Storage }).localStorage;
            }
        }
    });

    describe('afterSubmit', () => {
        it('remembers pending when the form stayed on its page', () => {
            expect(afterSubmit('Index', 'ada@example.com', storage)).toEqual({
                state: 'pending',
                email: 'ada@example.com',
            });
            expect(recall(storage)?.state).toBe('pending');
        });

        /** Direct subscribe or a failure: the Status page records the real outcome. */
        it('leaves it to the Status page when the submit landed there', () => {
            remember('subscribed', 'ada@example.com', storage);

            expect(
                afterSubmit('Newsletter::Status', 'ada@example.com', storage),
            ).toBeNull();
            expect(recall(storage)?.state).toBe('subscribed');
        });
    });
});
