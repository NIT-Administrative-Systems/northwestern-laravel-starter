import type {
    BaseDiffOptions,
    LineDiffTypes,
    ThemeTypes,
    ThemesType,
} from "@pierre/diffs";
import { FileDiff } from "@pierre/diffs";

declare global {
    interface Window {
        Alpine: typeof import("alpinejs");
    }
}

type JsonPrimitive = string | number | boolean | null;

interface JsonObject {
    [key: string]: JsonValue;
}

type JsonValue = JsonPrimitive | JsonObject | JsonValue[];

type AuditValues = JsonValue | null;

function getFilamentTheme(): Exclude<ThemeTypes, "system"> {
    return document.documentElement.classList.contains("dark")
        ? "dark"
        : "light";
}

function toJson(values: AuditValues): string {
    if (values == null) return "{}\n";
    return JSON.stringify(values, null, 2) + "\n";
}

window.Alpine.data(
    "auditDiffViewer",
    (oldValues: AuditValues, newValues: AuditValues) => {
        // Kept out of the component's data: Alpine wraps reactive objects in
        // proxies, and FileDiff's private fields can't be read through one.
        let diffInstance: FileDiff | null = null;

        return {
            diffStyle: "split" as NonNullable<BaseDiffOptions["diffStyle"]>,
            lineDiffType: "word" as LineDiffTypes,
            diffIndicators: "bars" as NonNullable<
                BaseDiffOptions["diffIndicators"]
            >,
            overflow: "wrap" as NonNullable<BaseDiffOptions["overflow"]>,

            init() {
                this.createDiff(toJson(oldValues), toJson(newValues));

                this.$watch("$store.theme", () => {
                    diffInstance?.setThemeType(getFilamentTheme());
                });
            },

            createDiff(oldJson: string, newJson: string) {
                diffInstance?.cleanUp();

                const container: HTMLElement = this.$refs.diffContainer;
                while (container.firstChild) {
                    container.removeChild(container.firstChild);
                }

                const theme: ThemesType = {
                    dark: "pierre-dark",
                    light: "pierre-light",
                };

                diffInstance = new FileDiff({
                    theme,
                    themeType: getFilamentTheme(),
                    diffStyle: this.diffStyle,
                    lineDiffType: this.lineDiffType,
                    diffIndicators: this.diffIndicators,
                    overflow: this.overflow,
                    disableFileHeader: true,
                    disableLineNumbers: false,
                });

                diffInstance.render({
                    oldFile: {
                        name: "previous_values.json",
                        contents: oldJson,
                    },
                    newFile: {
                        name: "new_values.json",
                        contents: newJson,
                    },
                    containerWrapper: container,
                });
            },

            updateOption(option: "diffStyle" | "overflow", value: string) {
                if (option === "diffStyle") {
                    this.diffStyle = value as NonNullable<
                        BaseDiffOptions["diffStyle"]
                    >;
                } else {
                    this.overflow = value as NonNullable<
                        BaseDiffOptions["overflow"]
                    >;
                }
                this.createDiff(toJson(oldValues), toJson(newValues));
            },

            destroy() {
                diffInstance?.cleanUp();
                diffInstance = null;
            },
        };
    },
);
