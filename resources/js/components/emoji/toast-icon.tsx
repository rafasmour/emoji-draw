import { type IconProps } from 'react-toastify';

const TOAST_EMOJIS: Record<IconProps['type'], string> = {
    success: '🎉',
    error: '🚫',
    warning: '⚠️',
    info: '💬',
    default: '💬',
};

/** Pass as `icon` to ToastContainer so every toast leads with an emoji. */
export const toastIcon = ({ type, isLoading }: IconProps) => (
    <span aria-hidden="true" className="text-xl leading-none">
        {isLoading ? '🌀' : TOAST_EMOJIS[type]}
    </span>
);
