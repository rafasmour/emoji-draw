import { Emoji, EmojiIcon } from '@/components/emoji/emoji-icon';
import { Button } from '@/components/ui/button';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { type Tone } from '@/lib/emoji';
import { updateRoomSettings } from '@/requests/room/room';
import { type RoomSettingsPayload } from '@/types/events';
import { useId, useState, type ReactNode } from 'react';

type EditableSettings = Pick<
    RoomSettingsPayload,
    'rounds' | 'timeLimit' | 'cap' | 'difficulty' | 'public'
>;

// Bounds mirror UpdateRoomSettingsRequest.
const ROUNDS = { min: 1, max: 10 };
const MAX_CAP = 50;
const MIN_CAP = 2;
const TIME_LIMITS = [30, 60, 120];

const DIFFICULTIES: Array<{
    value: RoomSettingsPayload['difficulty'];
    label: string;
    heat: number;
}> = [
    { value: 'easy', label: 'Easy', heat: 1 },
    { value: 'medium', label: 'Medium', heat: 2 },
    { value: 'hard', label: 'Hard', heat: 3 },
];

interface RoomSettingsPanelProps {
    roomId: string;
    settings: RoomSettingsPayload;
    playerCount: number;
    onSaved: (settings: RoomSettingsPayload) => void;
}

/** Owner-only editor for the lobby's game settings. */
export function RoomSettingsPanel({
    roomId,
    settings,
    playerCount,
    onSaved,
}: RoomSettingsPanelProps) {
    const [draft, setDraft] = useState<Partial<EditableSettings>>({});
    const [saving, setSaving] = useState(false);

    const values: EditableSettings = {
        rounds: draft.rounds ?? settings.rounds,
        timeLimit: draft.timeLimit ?? settings.timeLimit,
        cap: draft.cap ?? settings.cap,
        difficulty: draft.difficulty ?? settings.difficulty,
        public: draft.public ?? settings.public,
    };
    const changes = Object.fromEntries(
        Object.entries(draft).filter(
            ([key, value]) => settings[key as keyof EditableSettings] !== value,
        ),
    ) as Partial<EditableSettings>;
    const dirty = Object.keys(changes).length > 0;
    const minCap = Math.max(MIN_CAP, playerCount);

    const edit = <K extends keyof EditableSettings>(
        key: K,
        value: EditableSettings[K],
    ) => setDraft((prev) => ({ ...prev, [key]: value }));

    const save = async () => {
        setSaving(true);
        const saved = await updateRoomSettings(roomId, changes);
        setSaving(false);

        if (saved) {
            onSaved(saved);
            setDraft({});
        }
    };

    return (
        <section
            aria-labelledby="settings-heading"
            className="rounded-3xl bg-card p-5 surface sm:p-6"
        >
            <div className="mb-2 flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
                <h2
                    id="settings-heading"
                    className="flex items-center gap-2.5 text-xl font-bold"
                >
                    <EmojiIcon emoji="🎛️" tone="grape" />
                    Game settings
                </h2>
                <span className="text-sm text-muted-foreground">
                    Only you can change these
                </span>
            </div>

            <div className="divide-y divide-border">
                <SettingRow emoji="🔁" tone="sky" label="Rounds">
                    {(labelId) => (
                        <Stepper
                            labelledBy={labelId}
                            value={values.rounds}
                            min={ROUNDS.min}
                            max={ROUNDS.max}
                            unit="rounds"
                            onChange={(rounds) => edit('rounds', rounds)}
                        />
                    )}
                </SettingRow>

                <SettingRow emoji="⏱️" tone="tangerine" label="Drawing time">
                    {(labelId) => (
                        <Segmented
                            labelledBy={labelId}
                            value={String(values.timeLimit)}
                            onChange={(timeLimit) =>
                                edit('timeLimit', Number(timeLimit))
                            }
                            options={TIME_LIMITS.map((seconds) => ({
                                value: String(seconds),
                                label: `${seconds}s`,
                            }))}
                        />
                    )}
                </SettingRow>

                <SettingRow emoji="👥" tone="sun" label="Max players">
                    {(labelId) => (
                        <Stepper
                            labelledBy={labelId}
                            value={values.cap}
                            min={minCap}
                            max={MAX_CAP}
                            unit="players"
                            onChange={(cap) => edit('cap', cap)}
                        />
                    )}
                </SettingRow>

                <SettingRow emoji="🌶️" tone="cherry" label="Difficulty">
                    {(labelId) => (
                        <Segmented
                            labelledBy={labelId}
                            value={values.difficulty}
                            onChange={(difficulty) =>
                                edit(
                                    'difficulty',
                                    difficulty as EditableSettings['difficulty'],
                                )
                            }
                            options={DIFFICULTIES.map((option) => ({
                                value: option.value,
                                label: (
                                    <>
                                        <Heat level={option.heat} />
                                        {option.label}
                                    </>
                                ),
                            }))}
                        />
                    )}
                </SettingRow>

                <SettingRow
                    emoji={values.public ? '🌍' : '🔒'}
                    tone={values.public ? 'clover' : 'grape'}
                    label="Who can join"
                    hint={
                        values.public
                            ? 'Listed on the rooms page for anyone to join.'
                            : 'Hidden from the rooms page. Share the room code to invite people.'
                    }
                >
                    {(labelId) => (
                        <Segmented
                            labelledBy={labelId}
                            value={values.public ? 'public' : 'private'}
                            onChange={(visibility) =>
                                edit('public', visibility === 'public')
                            }
                            options={[
                                {
                                    value: 'public',
                                    label: (
                                        <>
                                            <Emoji>🌍</Emoji>
                                            Public
                                        </>
                                    ),
                                },
                                {
                                    value: 'private',
                                    label: (
                                        <>
                                            <Emoji>🔒</Emoji>
                                            Private
                                        </>
                                    ),
                                },
                            ]}
                        />
                    )}
                </SettingRow>
            </div>

            <div className="mt-2 flex flex-col gap-3 border-t border-border pt-5 sm:flex-row sm:items-center sm:justify-between">
                <p className="text-sm text-muted-foreground" aria-live="polite">
                    {dirty
                        ? 'You have unsaved changes.'
                        : 'Everyone in the lobby sees changes once you save.'}
                </p>
                <div className="flex justify-end gap-2">
                    {dirty && (
                        <Button
                            type="button"
                            variant="ghost"
                            disabled={saving}
                            onClick={() => setDraft({})}
                        >
                            Discard
                        </Button>
                    )}
                    <Button
                        type="button"
                        disabled={!dirty || saving}
                        onClick={save}
                    >
                        <Emoji>💾</Emoji>
                        {saving ? 'Saving…' : 'Save settings'}
                    </Button>
                </div>
            </div>
        </section>
    );
}

function SettingRow({
    emoji,
    tone,
    label,
    hint,
    children,
}: {
    emoji: string;
    tone: Tone;
    label: string;
    hint?: string;
    children: (labelId: string) => ReactNode;
}) {
    const labelId = useId();

    return (
        <div className="flex flex-col gap-3 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div className="flex min-w-0 items-center gap-2.5">
                <EmojiIcon emoji={emoji} tone={tone} />
                <div className="min-w-0">
                    <div id={labelId} className="font-semibold">
                        {label}
                    </div>
                    {hint && (
                        <p className="text-sm text-muted-foreground">{hint}</p>
                    )}
                </div>
            </div>
            <div className="shrink-0">{children(labelId)}</div>
        </div>
    );
}

function Segmented({
    labelledBy,
    value,
    onChange,
    options,
}: {
    labelledBy: string;
    value: string;
    onChange: (value: string) => void;
    options: Array<{ value: string; label: ReactNode }>;
}) {
    return (
        <ToggleGroup
            type="single"
            aria-labelledby={labelledBy}
            value={value}
            // Radix lets a single group be emptied; a setting always has a value.
            onValueChange={(next) => next && onChange(next)}
            className="flex w-full gap-0.5 rounded-xl border border-border bg-muted p-0.5 sm:w-auto"
        >
            {options.map((option) => (
                <ToggleGroupItem
                    key={option.value}
                    value={option.value}
                    className="h-8 flex-1 gap-1.5 rounded-lg px-3 font-semibold text-muted-foreground first:rounded-lg last:rounded-lg hover:bg-transparent hover:text-foreground data-[state=on]:bg-card data-[state=on]:text-foreground data-[state=on]:shadow-[inset_0_-2px_0_0_var(--key-edge)] sm:flex-none"
                >
                    {option.label}
                </ToggleGroupItem>
            ))}
        </ToggleGroup>
    );
}

function Stepper({
    labelledBy,
    value,
    min,
    max,
    unit,
    onChange,
}: {
    labelledBy: string;
    value: number;
    min: number;
    max: number;
    unit: string;
    onChange: (value: number) => void;
}) {
    return (
        <div
            role="group"
            aria-labelledby={labelledBy}
            className="flex w-full items-center justify-between gap-0.5 rounded-xl border border-border bg-muted p-0.5 sm:w-fit"
        >
            <StepKey
                label={`Fewer ${unit}`}
                disabled={value <= min}
                onClick={() => onChange(Math.max(min, value - 1))}
            >
                −
            </StepKey>
            <output
                aria-live="polite"
                className="w-10 text-center font-mono text-base font-bold tabular-nums"
            >
                {value}
            </output>
            <StepKey
                label={`More ${unit}`}
                disabled={value >= max}
                onClick={() => onChange(Math.min(max, value + 1))}
            >
                +
            </StepKey>
        </div>
    );
}

function StepKey({
    label,
    disabled,
    onClick,
    children,
}: {
    label: string;
    disabled: boolean;
    onClick: () => void;
    children: string;
}) {
    return (
        <button
            type="button"
            aria-label={label}
            disabled={disabled}
            onClick={onClick}
            className="flex h-8 w-9 items-center justify-center rounded-lg bg-card font-mono text-lg leading-none font-bold shadow-[inset_0_-2px_0_0_var(--key-edge)] transition-transform outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50 active:translate-y-px disabled:pointer-events-none disabled:opacity-40"
        >
            <span aria-hidden="true">{children}</span>
        </button>
    );
}

/** Difficulty as a chili count. */
function Heat({ level }: { level: number }) {
    return (
        <span aria-hidden="true" className="flex -space-x-1.5">
            {Array.from({ length: level }, (_, index) => (
                <span key={index} className="text-[0.95em] leading-none">
                    🌶️
                </span>
            ))}
        </span>
    );
}
