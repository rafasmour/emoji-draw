import { EventName, EventPayload } from '@/types/events';
import { useEcho } from '@laravel/echo-react';
import { useLayoutEffect, useRef } from 'react';

export const useSocket = <E extends EventName>(
    channel: string,
    eventNames: E | E[],
    callback: (payload: EventPayload<E>) => void,
) => {
    // useEcho binds the listener once, so route through a ref to always
    // call the latest callback instead of the one from the first render.
    const callbackRef = useRef(callback);
    useLayoutEffect(() => {
        callbackRef.current = callback;
    });

    return useEcho(channel, eventNames, (payload: EventPayload<E>) => {
        callbackRef.current(payload);
    });
};
