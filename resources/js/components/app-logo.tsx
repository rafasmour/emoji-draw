import AppLogoIcon from './app-logo-icon';

export default function AppLogo() {
    return (
        <>
            <AppLogoIcon className="size-8 shrink-0" />
            <div className="ml-1 grid flex-1 text-left">
                <span className="mb-0.5 truncate font-display text-lg leading-tight">
                    Emoji Draw
                </span>
            </div>
        </>
    );
}
