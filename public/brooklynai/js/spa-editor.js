/* BrooklynAI SPA — workflow canvas editor.
   Drag-and-drop canvas in the style of modern automation builders.
   The backend API is untouched: reorder uses the existing step-update
   endpoint (positions stay, step contents move, {{ steps.N.output }}
   references are rewritten to follow their step), Picker uses the
   existing start/attach flow, and variable labels are display-only —
   saved config keeps the exact {{ template }} strings. */
(function () {
    "use strict";
    var Vue = window.Vue;
    var ref = Vue.ref,
        reactive = Vue.reactive,
        computed = Vue.computed,
        watch = Vue.watch,
        onMounted = Vue.onMounted,
        onUnmounted = Vue.onUnmounted;
    var BK = window.BK;
    var Pages = window.BKPages;

    function dataOf(res) {
        return res && res.data !== undefined ? res.data : res;
    }
    function fieldErrMap(err) {
        var out = {};
        if (err && err.body && err.body.errors) {
            Object.keys(err.body.errors).forEach(function (k) {
                out[k.replace(/^config\./, "")] = err.body.errors[k].join(" ");
            });
        }
        return out;
    }
    function rewriteStepRefs(value, mapping) {
        if (typeof value === "string") {
            return value.replace(
                /\{\{\s*steps\.(\d+)\.output/g,
                function (m, n) {
                    var mapped = mapping[parseInt(n, 10)];
                    return mapped ? "{{ steps." + mapped + ".output" : m;
                },
            );
        }
        if (Array.isArray(value))
            return value.map(function (v) {
                return rewriteStepRefs(v, mapping);
            });
        if (value && typeof value === "object") {
            var out = {};
            Object.keys(value).forEach(function (k) {
                out[k] = rewriteStepRefs(value[k], mapping);
            });
            return out;
        }
        return value;
    }

    /* Order-insensitive config comparison for dirty checks: key order
     and empty optional values must not mark a saved step as changed. */
    function canonicalValue(v) {
        if (Array.isArray(v)) return v.map(canonicalValue);
        if (v && typeof v === "object") {
            var out = {};
            Object.keys(v)
                .sort()
                .forEach(function (k) {
                    var val = v[k];
                    if (val === "" || val === null || val === undefined) return;
                    out[k] = canonicalValue(val);
                });
            return out;
        }
        return v;
    }
    function sameConfig(a, b) {
        return (
            JSON.stringify(canonicalValue(a || {})) ===
            JSON.stringify(canonicalValue(b || {}))
        );
    }

    Pages.editor = {
        props: { id: { type: String, required: true } },
        components: {
            FieldInput: BK.components.FieldInput,
            ConnGuard: BK.components.ConnGuard,
            VariablesPanel: BK.components.VariablesPanel,
            RouteLoader: BK.components.RouteLoader,
        },
        setup: function (props) {
            var wfId = props.id;
            var loading = ref(true),
                loadError = ref("");
            var resourcesLoading = ref(false);
            var loadStages = reactive([
                {
                    key: "workflow",
                    labelKey: "editor.stageWorkflow",
                    state: "pending",
                },
                {
                    key: "catalog",
                    labelKey: "editor.stageCatalog",
                    state: "pending",
                },
                {
                    key: "connections",
                    labelKey: "editor.stageConnections",
                    state: "pending",
                },
                {
                    key: "resources",
                    labelKey: "editor.stageResources",
                    state: "pending",
                },
            ]);
            var varsCache = {};
            var workflow = ref(null),
                catalog = ref([]),
                connections = ref([]),
                pickerRes = ref(null);
            var selected = ref({ kind: "goal" });
            var triggerDraft = reactive({
                integration_key: "",
                trigger_key: "",
                connection_id: "",
                interval_minutes: "",
                config: {},
            });
            var stepDrafts = reactive({});
            var addDraft = reactive({
                integration_key: "",
                action_key: "",
                connection_id: "",
                config: {},
            });
            var goalDraft = reactive({ name: "", description: "" });
            var variables = ref([]),
                varsLoading = ref(false);
            var validation = ref(null),
                validating = ref(false);
            var executions = ref([]),
                showExecutions = ref(false);
            var zoom = ref(1);
            var pickBusy = ref("");
            var saving = ref(false);
            var fieldErrors = ref({});
            var drag = reactive({ from: null, over: null, after: false });
            var menuPos = ref(null);
            /* Dynamic Run Test dialog state */
            var testOpen = ref(false);
            var testMode = ref("latest");
            var testCustom = ref("");
            var testCustomError = ref("");
            var testPreview = ref(null);
            var testResult = ref(null);
            var testBusy = ref("");
            var testError = ref("");
            var testErrorCode = ref("");
            var testSuggestedMode = ref("");

            var steps = computed(function () {
                return ((workflow.value && workflow.value.steps) || [])
                    .slice()
                    .sort(function (a, b) {
                        return a.position - b.position;
                    });
            });
            var trigger = computed(function () {
                return workflow.value ? workflow.value.trigger : null;
            });
            var stepLabels = computed(function () {
                var map = {};
                if (trigger.value)
                    map.trigger = BK.nodeLabel(
                        catalog.value,
                        trigger.value.integration_key,
                        trigger.value.trigger_key,
                        "trigger",
                    );
                steps.value.forEach(function (s) {
                    map[s.position] = BK.nodeLabel(
                        catalog.value,
                        s.integration_key,
                        s.action_key,
                        "action",
                    );
                });
                return map;
            });
            var triggerVariables = computed(function () {
                return (variables.value || []).filter(function (v) {
                    return v.source && v.source.type === "trigger";
                });
            });
            var intervalPresets = [
                {
                    labelKey: "editor.preset5",
                    value: 5,
                    noteKey: "editor.presetRecommended",
                },
                {
                    labelKey: "editor.preset10",
                    value: 10,
                    noteKey: "editor.presetLighter",
                },
                {
                    labelKey: "editor.preset60",
                    value: 60,
                    noteKey: "editor.presetHourly",
                },
                {
                    labelKey: "editor.preset1440",
                    value: 1440,
                    noteKey: "editor.presetDaily",
                },
            ];
            function setIntervalPreset(v) {
                triggerDraft.interval_minutes = String(v);
            }
            function triggerDef() {
                return BK.nodeDef(
                    catalog.value,
                    triggerDraft.integration_key,
                    triggerDraft.trigger_key,
                    "trigger",
                );
            }
            function stepDef(step) {
                return step
                    ? BK.nodeDef(
                          catalog.value,
                          step.integration_key,
                          step.action_key,
                          "action",
                      )
                    : null;
            }
            function addDef() {
                return BK.nodeDef(
                    catalog.value,
                    addDraft.integration_key,
                    addDraft.action_key,
                    "action",
                );
            }
            var triggerIntegrations = computed(function () {
                return catalog.value.filter(function (i) {
                    return (i.triggers || []).some(function (x) {
                        return x.executable;
                    });
                });
            });
            var triggerOptions = computed(function () {
                var ig = BK.igByKey(
                    catalog.value,
                    triggerDraft.integration_key,
                );
                return ig
                    ? (ig.triggers || []).filter(function (x) {
                          return x.executable;
                      })
                    : [];
            });
            var actionIntegrations = computed(function () {
                return catalog.value.filter(function (i) {
                    return (i.actions || []).some(function (a) {
                        return a.executable;
                    });
                });
            });
            var actionOptions = computed(function () {
                var ig = BK.igByKey(catalog.value, addDraft.integration_key);
                return ig
                    ? (ig.actions || []).filter(function (a) {
                          return a.executable;
                      })
                    : [];
            });
            function connList(capability) {
                return BK.capableConnections(connections.value, capability);
            }
            function connName(id) {
                var c = connections.value.find(function (x) {
                    return String(x.id) === String(id);
                });
                return c ? c.email || "#" + c.id : BK.t("editor.noConnection");
            }
            function resourceFor(kind, position, fieldKey) {
                if (!pickerRes.value) return { name: "", error: "" };
                var node =
                    kind === "trigger"
                        ? pickerRes.value.trigger
                        : (pickerRes.value.steps || []).find(function (s) {
                              return String(s.position) === String(position);
                          });
                if (!node || node.config_key !== fieldKey || !node.resource)
                    return { name: "", error: "" };
                return {
                    name: node.resource.name || "",
                    error: node.resource.error || "",
                };
            }

            function initDrafts() {
                if (!workflow.value) return;
                goalDraft.name = workflow.value.name || "";
                goalDraft.description = workflow.value.description || "";
                var t = trigger.value;
                if (t) {
                    triggerDraft.integration_key = t.integration_key;
                    triggerDraft.trigger_key = t.trigger_key;
                    triggerDraft.connection_id = t.connection_id
                        ? String(t.connection_id)
                        : "";
                    triggerDraft.interval_minutes = t.interval_minutes
                        ? String(t.interval_minutes)
                        : "";
                    var def = BK.nodeDef(
                        catalog.value,
                        t.integration_key,
                        t.trigger_key,
                        "trigger",
                    );
                    triggerDraft.config = BK.draftFromConfig(
                        def ? def.config : {},
                        t.config || {},
                    );
                } else {
                    var igs = triggerIntegrations.value;
                    triggerDraft.integration_key = igs.length
                        ? igs[0].integration_key
                        : "";
                    var opts = triggerOptions.value;
                    triggerDraft.trigger_key = opts.length
                        ? opts[0].trigger_key
                        : "";
                    triggerDraft.connection_id = "";
                    triggerDraft.interval_minutes = "";
                    var d2 = triggerDef();
                    triggerDraft.config = BK.draftFromConfig(
                        d2 ? d2.config : {},
                        {},
                    );
                }
                Object.keys(stepDrafts).forEach(function (k) {
                    delete stepDrafts[k];
                });
                steps.value.forEach(function (s) {
                    var def = stepDef(s);
                    stepDrafts[s.position] = {
                        connection_id: s.connection_id
                            ? String(s.connection_id)
                            : "",
                        config: BK.draftFromConfig(
                            def ? def.config : {},
                            s.config || {},
                        ),
                    };
                });
                var aig = actionIntegrations.value;
                if (!addDraft.integration_key && aig.length)
                    addDraft.integration_key = aig[0].integration_key;
                var aopts = actionOptions.value;
                if (!addDraft.action_key && aopts.length)
                    addDraft.action_key = aopts[0].action_key;
                var ad = addDef();
                addDraft.config = BK.draftFromConfig(ad ? ad.config : {}, {});
                addDraft.connection_id = "";
            }

            function setStage(key, state) {
                loadStages.forEach(function (st) {
                    if (st.key === key) st.state = state;
                });
            }
            function stageJob(key, promise) {
                setStage(key, "active");
                return promise.then(
                    function (v) {
                        setStage(key, "done");
                        return v;
                    },
                    function (e) {
                        setStage(key, "error");
                        throw e;
                    },
                );
            }

            /* Parallel + progressive loading: workflow/catalog/connections
         paint the canvas as soon as they land; picked-file resources
         (the Google-backed call) fill in after, without blocking the
         canvas. Catalog and connections come from the session cache
         after their first fetch. Reloads after saves keep the canvas
         visible and only refetch what a save can change. */
            async function loadAll(keepSelection) {
                if (keepSelection) varsCache = {};
                resourcesLoading.value = true;
                var workflowJob = stageJob(
                    "workflow",
                    BrooklynApi.get("/workflows/" + wfId).then(dataOf),
                );
                var catalogJob = stageJob("catalog", BK.fetchCatalog());
                var connectionsJob = stageJob(
                    "connections",
                    BK.fetchConnections(),
                );
                var resourcesJob = stageJob(
                    "resources",
                    BrooklynApi.get(
                        "/workflows/" + wfId + "/picker-resources",
                    ).catch(function () {
                        return null;
                    }),
                );
                var painted = await Promise.allSettled([
                    workflowJob,
                    catalogJob,
                    connectionsJob,
                ]);
                if (painted[0].status === "rejected") {
                    loadError.value = BrooklynApi.errMessage(painted[0].reason);
                    loading.value = false;
                    resourcesLoading.value = false;
                    return;
                }
                workflow.value = painted[0].value;
                catalog.value =
                    painted[1].status === "fulfilled" ? painted[1].value : [];
                connections.value =
                    painted[2].status === "fulfilled" ? painted[2].value : [];
                initDrafts();
                if (!keepSelection) selected.value = { kind: "goal" };
                loading.value = false;
                pickerRes.value = await resourcesJob;
                resourcesLoading.value = false;
                loadVariables();
            }

            async function loadVariables() {
                var forStep = "";
                if (selected.value.kind === "step")
                    forStep = selected.value.position;
                if (selected.value.kind === "trigger") forStep = 1;
                var cacheKey = wfId + ":" + (forStep || "all");
                if (varsCache[cacheKey]) {
                    variables.value = varsCache[cacheKey];
                    return;
                }
                varsLoading.value = true;
                try {
                    var res = await BrooklynApi.get(
                        "/workflows/" +
                            wfId +
                            "/variables" +
                            (forStep ? "?for_step=" + forStep : ""),
                    );
                    variables.value =
                        (dataOf(res) && dataOf(res).variables) || [];
                    varsCache[cacheKey] = variables.value;
                } catch (e) {
                    variables.value = [];
                }
                varsLoading.value = false;
            }
            watch(
                selected,
                function () {
                    fieldErrors.value = {};
                    loadVariables();
                },
                { deep: true },
            );

            /* ----- dirty / status ----- */
            function stepDirty(step) {
                var d = stepDrafts[step.position];
                if (!d) return false;
                var def = stepDef(step);
                var cfg = BK.configFromDraft(def ? def.config : {}, d.config);
                return (
                    !sameConfig(cfg, step.config || {}) ||
                    String(d.connection_id || "") !==
                        String(step.connection_id || "")
                );
            }
            function triggerDirty() {
                var t = trigger.value;
                var def = triggerDef();
                var cfg = BK.configFromDraft(
                    def ? def.config : {},
                    triggerDraft.config,
                );
                if (!t) return true;
                return (
                    triggerDraft.integration_key !== t.integration_key ||
                    triggerDraft.trigger_key !== t.trigger_key ||
                    String(triggerDraft.connection_id || "") !==
                        String(t.connection_id || "") ||
                    String(triggerDraft.interval_minutes || "") !==
                        String(t.interval_minutes || "") ||
                    !sameConfig(cfg, t.config || {})
                );
            }
            var dirtyAny = computed(function () {
                if (!workflow.value) return false;
                if (
                    goalDraft.name !== (workflow.value.name || "") ||
                    goalDraft.description !== (workflow.value.description || "")
                )
                    return true;
                if (trigger.value && triggerDirty()) return true;
                return steps.value.some(function (s) {
                    return stepDirty(s);
                });
            });
            function missingRequired(def, cfg) {
                if (!def || !def.config) return false;
                return Object.keys(def.config).some(function (k) {
                    return (
                        def.config[k].required &&
                        (cfg[k] === undefined ||
                            cfg[k] === null ||
                            cfg[k] === "")
                    );
                });
            }
            function stepStatus(step) {
                var def = stepDef(step);
                if (def && def.executable === false)
                    return {
                        label: BK.t("editor.stNotImplemented"),
                        cls: "bg-red-500/15 text-red-300 border-red-500/30",
                    };
                if (stepDirty(step))
                    return {
                        label: BK.t("editor.stUnsaved"),
                        cls: "bg-amber-500/15 text-amber-300 border-amber-500/30",
                    };
                if (def && def.capability && !connList(def.capability).length)
                    return {
                        label: BK.t("editor.stConnectFirst"),
                        cls: "bg-amber-500/15 text-amber-300 border-amber-500/30",
                    };
                if (missingRequired(def, step.config || {}))
                    return {
                        label: BK.t("editor.stConfigure"),
                        cls: "bg-amber-500/15 text-amber-300 border-amber-500/30",
                    };
                return {
                    label: BK.t("editor.stConfigured"),
                    cls: "bg-emerald-500/15 text-emerald-300 border-emerald-500/30",
                };
            }
            function triggerStatus() {
                if (!trigger.value)
                    return {
                        label: BK.t("editor.stConfigure"),
                        cls: "bg-amber-500/15 text-amber-300 border-amber-500/30",
                    };
                if (triggerDirty())
                    return {
                        label: BK.t("editor.stUnsaved"),
                        cls: "bg-amber-500/15 text-amber-300 border-amber-500/30",
                    };
                var def = BK.nodeDef(
                    catalog.value,
                    trigger.value.integration_key,
                    trigger.value.trigger_key,
                    "trigger",
                );
                if (def && def.capability && !connList(def.capability).length)
                    return {
                        label: BK.t("editor.stConnectFirst"),
                        cls: "bg-amber-500/15 text-amber-300 border-amber-500/30",
                    };
                if (missingRequired(def, trigger.value.config || {}))
                    return {
                        label: BK.t("editor.stConfigure"),
                        cls: "bg-amber-500/15 text-amber-300 border-amber-500/30",
                    };
                return {
                    label: BK.t("editor.stConfigured"),
                    cls: "bg-emerald-500/15 text-emerald-300 border-emerald-500/30",
                };
            }

            /* ----- selection helpers ----- */
            function selectGoal() {
                selected.value = { kind: "goal" };
                menuPos.value = null;
            }
            function selectTrigger() {
                selected.value = { kind: "trigger" };
                menuPos.value = null;
            }
            function selectStep(pos) {
                selected.value = { kind: "step", position: pos };
                menuPos.value = null;
            }
            function selectAdd() {
                selected.value = { kind: "add" };
                menuPos.value = null;
            }
            var selectedStep = computed(function () {
                if (selected.value.kind !== "step") return null;
                return (
                    steps.value.find(function (s) {
                        return s.position === selected.value.position;
                    }) || null
                );
            });
            function onTriggerIntegrationChange() {
                var opts = triggerOptions.value;
                triggerDraft.trigger_key = opts.length
                    ? opts[0].trigger_key
                    : "";
                onTriggerKeyChange();
            }
            function onTriggerKeyChange() {
                var def = triggerDef();
                triggerDraft.config = BK.draftFromConfig(
                    def ? def.config : {},
                    {},
                );
                if (
                    def &&
                    def.capability &&
                    triggerDraft.connection_id &&
                    !connList(def.capability).some(function (c) {
                        return (
                            String(c.id) === String(triggerDraft.connection_id)
                        );
                    })
                ) {
                    triggerDraft.connection_id = "";
                }
            }
            function onAddIntegrationChange() {
                var opts = actionOptions.value;
                addDraft.action_key = opts.length ? opts[0].action_key : "";
                onAddActionChange();
            }
            function onAddActionChange() {
                var def = addDef();
                addDraft.config = BK.draftFromConfig(def ? def.config : {}, {});
                addDraft.connection_id = "";
            }
            function connectCapability(cap) {
                BK.startConnect(cap, "#/workflows/" + wfId);
            }

            /* ----- saves ----- */
            async function saveGoal() {
                saving.value = true;
                fieldErrors.value = {};
                try {
                    await BrooklynApi.put("/workflows/" + wfId, {
                        name: goalDraft.name.trim(),
                        description: goalDraft.description || null,
                    });
                    BK.toast(BK.t("editor.workflowUpdated"), "success");
                    await loadAll(true);
                } catch (err) {
                    fieldErrors.value = fieldErrMap(err);
                    BK.toast(BrooklynApi.errMessage(err), "error");
                }
                saving.value = false;
            }
            async function saveTrigger() {
                var def = triggerDef();
                if (def && def.capability && !connList(def.capability).length) {
                    BK.toast(
                        BK.t("editor.connectFirstTrigger", {
                            cap: BK.capabilityLabel(def.capability),
                        }),
                        "error",
                    );
                    return;
                }
                saving.value = true;
                fieldErrors.value = {};
                var body = {
                    integration_key: triggerDraft.integration_key,
                    trigger_key: triggerDraft.trigger_key,
                    connection_id: triggerDraft.connection_id
                        ? parseInt(triggerDraft.connection_id, 10)
                        : null,
                    config: BK.configFromDraft(
                        def ? def.config : {},
                        triggerDraft.config,
                    ),
                };
                if (triggerDraft.interval_minutes)
                    body.interval_minutes = parseInt(
                        triggerDraft.interval_minutes,
                        10,
                    );
                try {
                    await BrooklynApi.put(
                        "/workflows/" + wfId + "/trigger",
                        body,
                    );
                    BK.toast(BK.t("editor.triggerSaved"), "success");
                    validation.value = null;
                    await loadAll(true);
                } catch (err) {
                    fieldErrors.value = fieldErrMap(err);
                    BK.toast(BrooklynApi.errMessage(err), "error");
                }
                saving.value = false;
            }
            async function removeTrigger() {
                if (
                    !(await BK.confirmDialog({
                        title: BK.t("editor.removeTriggerTitle"),
                        body: BK.t("editor.removeTriggerBody"),
                        okLabel: BK.t("common.remove"),
                        danger: true,
                    }))
                )
                    return;
                try {
                    await BrooklynApi.del("/workflows/" + wfId + "/trigger");
                    BK.toast(BK.t("editor.triggerRemoved"), "success");
                    validation.value = null;
                    await loadAll(true);
                } catch (err) {
                    BK.toast(BrooklynApi.errMessage(err), "error");
                }
            }
            async function saveStep() {
                var step = selectedStep.value;
                if (!step) return;
                var def = stepDef(step);
                if (def && def.capability && !connList(def.capability).length) {
                    BK.toast(
                        BK.t("editor.connectFirstStep", {
                            cap: BK.capabilityLabel(def.capability),
                        }),
                        "error",
                    );
                    return;
                }
                saving.value = true;
                fieldErrors.value = {};
                var d = stepDrafts[step.position];
                var body = {
                    integration_key: step.integration_key,
                    action_key: step.action_key,
                    connection_id: d.connection_id
                        ? parseInt(d.connection_id, 10)
                        : null,
                    config: BK.configFromDraft(def ? def.config : {}, d.config),
                };
                try {
                    await BrooklynApi.put(
                        "/workflows/" + wfId + "/steps/" + step.position,
                        body,
                    );
                    BK.toast(
                        BK.t("editor.stepSaved", { n: step.position }),
                        "success",
                    );
                    validation.value = null;
                    await loadAll(true);
                } catch (err) {
                    fieldErrors.value = fieldErrMap(err);
                    BK.toast(BrooklynApi.errMessage(err), "error");
                }
                saving.value = false;
            }
            async function deleteStep(pos) {
                if (
                    !(await BK.confirmDialog({
                        title: BK.t("editor.deleteStepTitle", { n: pos }),
                        body: BK.t("editor.deleteStepBody"),
                        okLabel: BK.t("common.delete"),
                        danger: true,
                    }))
                )
                    return;
                try {
                    await BrooklynApi.del(
                        "/workflows/" + wfId + "/steps/" + pos,
                    );
                    BK.toast(BK.t("editor.stepDeleted", { n: pos }), "success");
                    validation.value = null;
                    selected.value = { kind: "goal" };
                    await loadAll(true);
                } catch (err) {
                    BK.toast(BrooklynApi.errMessage(err), "error");
                }
            }
            async function addStep() {
                var def = addDef();
                if (def && def.capability && !connList(def.capability).length) {
                    BK.toast(
                        BK.t("editor.connectFirstAdd", {
                            cap: BK.capabilityLabel(def.capability),
                        }),
                        "error",
                    );
                    return;
                }
                saving.value = true;
                fieldErrors.value = {};
                var body = {
                    integration_key: addDraft.integration_key,
                    action_key: addDraft.action_key,
                    connection_id: addDraft.connection_id
                        ? parseInt(addDraft.connection_id, 10)
                        : null,
                    config: BK.configFromDraft(
                        def ? def.config : {},
                        addDraft.config,
                    ),
                };
                try {
                    var res = await BrooklynApi.post(
                        "/workflows/" + wfId + "/steps",
                        body,
                    );
                    var pos = dataOf(res) && dataOf(res).position;
                    BK.toast(BK.t("editor.stepAdded", { n: pos }), "success");
                    validation.value = null;
                    await loadAll(true);
                    if (pos) selected.value = { kind: "step", position: pos };
                } catch (err) {
                    fieldErrors.value = fieldErrMap(err);
                    BK.toast(BrooklynApi.errMessage(err), "error");
                }
                saving.value = false;
            }

            /* ----- Picker (existing start/attach flow, unchanged) ----- */
            async function startPicker(fieldKey) {
                var kind = selected.value.kind;
                var nodeType, nodeId, def;
                if (kind === "trigger") {
                    if (!trigger.value || !trigger.value.id) {
                        BK.toast(
                            BK.t("editor.saveTriggerFirstPicker"),
                            "error",
                        );
                        return;
                    }
                    nodeType = "trigger";
                    nodeId = trigger.value.id;
                    def = triggerDef();
                } else if (kind === "step") {
                    var step = selectedStep.value;
                    if (!step) return;
                    nodeType = "action";
                    nodeId = step.position;
                    def = stepDef(step);
                } else {
                    BK.toast(BK.t("editor.addStepFirstPicker"), "error");
                    return;
                }
                var fieldDef = def && def.config ? def.config[fieldKey] : null;
                var rtype =
                    fieldDef && fieldDef.picker
                        ? fieldDef.picker.resource_type
                        : "drive_file";
                if (!BK.hasDriveConnection(connections.value)) {
                    BK.toast(BK.t("editor.connectDriveFirst"), "error");
                    return;
                }
                pickBusy.value = fieldKey;
                try {
                    var res = await BrooklynApi.post("/picker/start", {
                        resource_type: rtype,
                    });
                    if (!res.picker_url)
                        throw new Error(BK.t("editor.pickerUrlMissing"));
                    var pickerOrigin = null;
                    try {
                        pickerOrigin = new URL(res.picker_url).origin;
                    } catch (e) {}
                    if (
                        pickerOrigin &&
                        pickerOrigin !== window.location.origin
                    ) {
                        BK.toast(
                            BK.t("editor.pickerOriginMismatch", {
                                origin: pickerOrigin,
                                current: window.location.origin,
                            }),
                            "error",
                        );
                        pickBusy.value = "";
                        return;
                    }
                    try {
                        localStorage.removeItem("brooklynai.picker.result");
                    } catch (e) {}
                    var popup = window.open(
                        res.picker_url,
                        "brooklynai-picker",
                        "width=" +
                            Math.min(
                                1180,
                                Math.max(900, window.screen.availWidth - 80),
                            ) +
                            ",height=" +
                            Math.min(
                                820,
                                Math.max(640, window.screen.availHeight - 80),
                            ) +
                            ",resizable=yes,scrollbars=yes",
                    );
                    if (!popup) {
                        BK.toast(BK.t("editor.popupBlocked"), "error");
                        pickBusy.value = "";
                        return;
                    }
                    var done = false,
                        check = null;
                    function finish(d) {
                        if (done) return;
                        done = true;
                        if (check) clearInterval(check);
                        window.removeEventListener("message", onMsg);
                        if (!d || d.status !== "ok" || !d.ticket) {
                            pickBusy.value = "";
                            BK.toast(
                                BK.t("editor.pickerFailed", {
                                    error:
                                        (d && d.error) ||
                                        BK.t("editor.pickerCancelled"),
                                }),
                                "error",
                            );
                            return;
                        }
                        attachTicket(d.ticket, nodeType, nodeId);
                    }
                    function onMsg(e) {
                        if (
                            e.origin !== window.location.origin &&
                            e.origin !== pickerOrigin
                        )
                            return;
                        var d = e.data || {};
                        if (d.type !== "brooklynai.picker.result") return;
                        finish(d);
                    }
                    window.addEventListener("message", onMsg);
                    check = setInterval(function () {
                        if (!popup.closed || done) return;
                        clearInterval(check);
                        setTimeout(function () {
                            if (done) return;
                            var stored = null;
                            try {
                                stored = JSON.parse(
                                    localStorage.getItem(
                                        "brooklynai.picker.result",
                                    ) || "null",
                                );
                            } catch (e) {}
                            if (
                                stored &&
                                stored.type === "brooklynai.picker.result" &&
                                stored.ts &&
                                Date.now() - stored.ts < 300000
                            ) {
                                finish(stored);
                                return;
                            }
                            window.removeEventListener("message", onMsg);
                            pickBusy.value = "";
                            BK.toast(BK.t("editor.pickerClosed"), "error");
                        }, 1500);
                    }, 800);
                    setTimeout(function () {
                        if (check) clearInterval(check);
                        window.removeEventListener("message", onMsg);
                        if (!done) pickBusy.value = "";
                    }, 300000);
                } catch (err) {
                    pickBusy.value = "";
                    BK.toast(
                        BrooklynApi.errMessage(err) +
                            (BrooklynApi.errCode(err) ===
                            "drive_connection_required"
                                ? BK.t("editor.driveRequiredSuffix")
                                : ""),
                        "error",
                    );
                }
            }
            async function attachTicket(ticket, nodeType, nodeId) {
                try {
                    var res = await BrooklynApi.post("/picker/attach", {
                        ticket: ticket,
                        workflow_id: parseInt(wfId, 10),
                        node_type: nodeType,
                        node_id: nodeId,
                    });
                    BK.toast(
                        BK.t("editor.picked", {
                            name:
                                res.resource && res.resource.name
                                    ? res.resource.name
                                    : BK.t("editor.resourceAttached"),
                        }),
                        "success",
                    );
                    validation.value = null;
                    await loadAll(true);
                } catch (err) {
                    BK.toast(
                        BrooklynApi.errMessage(err) +
                            (BrooklynApi.errCode(err)
                                ? " (" + BrooklynApi.errCode(err) + ")"
                                : ""),
                        "error",
                    );
                } finally {
                    pickBusy.value = "";
                }
            }

            /* ----- drag reorder (positions stay, contents move) ----- */
            function onDragStart(e, pos) {
                drag.from = pos;
                drag.over = null;
                try {
                    e.dataTransfer.setData("text/plain", String(pos));
                    e.dataTransfer.effectAllowed = "move";
                } catch (err) {}
            }
            function onDragOver(e, pos) {
                if (drag.from === null || drag.from === pos) return;
                e.preventDefault();
                var rect = e.currentTarget.getBoundingClientRect();
                drag.over = pos;
                drag.after = e.clientX - rect.left > rect.width / 2;
            }
            function onDrop(e, pos) {
                e.preventDefault();
                var from = drag.from,
                    after = drag.after;
                drag.from = null;
                drag.over = null;
                if (from === null || from === pos) return;
                reorder(from, pos, after);
            }
            function onDragEnd() {
                drag.from = null;
                drag.over = null;
            }
            async function reorder(fromPos, targetPos, after) {
                var list = steps.value.slice();
                var fromIdx = list.findIndex(function (s) {
                    return s.position === fromPos;
                });
                var targetIdx = list.findIndex(function (s) {
                    return s.position === targetPos;
                });
                if (fromIdx === -1 || targetIdx === -1) return;
                var moved = list.splice(fromIdx, 1)[0];
                var insertIdx = list.findIndex(function (s) {
                    return s.position === targetPos;
                });
                if (after) insertIdx += 1;
                list.splice(insertIdx, 0, moved);
                var slots = steps.value.map(function (s) {
                    return s.position;
                });
                var mapping = {};
                list.forEach(function (s, i) {
                    mapping[s.position] = slots[i];
                });
                var changed = list.some(function (s, i) {
                    return s.position !== slots[i];
                });
                if (!changed) return;
                saving.value = true;
                try {
                    for (var i = 0; i < list.length; i++) {
                        var content = list[i],
                            slot = slots[i];
                        if (content.position === slot) continue;
                        await BrooklynApi.put(
                            "/workflows/" + wfId + "/steps/" + slot,
                            {
                                integration_key: content.integration_key,
                                action_key: content.action_key,
                                connection_id: content.connection_id || null,
                                config: rewriteStepRefs(
                                    BK.clone(content.config || {}),
                                    mapping,
                                ),
                            },
                        );
                    }
                    BK.toast(BK.t("editor.reorderDone"), "success");
                    validation.value = null;
                    await loadAll(true);
                    await validate();
                } catch (err) {
                    BK.toast(
                        BK.t("editor.reorderFailed", {
                            error: BrooklynApi.errMessage(err),
                        }),
                        "error",
                    );
                    await loadAll(true);
                }
                saving.value = false;
            }
            function moveStep(pos, dir) {
                var list = steps.value;
                var idx = list.findIndex(function (s) {
                    return s.position === pos;
                });
                var target = list[idx + dir];
                if (!target) return;
                reorder(pos, target.position, dir > 0);
            }

            /* ----- validate / activate / pause / run ----- */
            async function validate() {
                validating.value = true;
                try {
                    var res = await BrooklynApi.post(
                        "/workflows/" + wfId + "/validate",
                        {},
                    );
                    validation.value = dataOf(res);
                    if (validation.value && validation.value.valid)
                        BK.toast(BK.t("editor.workflowValid"), "success");
                } catch (err) {
                    BK.toast(BrooklynApi.errMessage(err), "error");
                }
                validating.value = false;
            }
            async function activate() {
                try {
                    await BrooklynApi.post(
                        "/workflows/" + wfId + "/activate",
                        {},
                    );
                    BK.toast(BK.t("editor.workflowLive"), "success");
                    await loadAll(true);
                } catch (err) {
                    BK.toast(BrooklynApi.errMessage(err), "error");
                }
            }
            async function pause() {
                try {
                    await BrooklynApi.post("/workflows/" + wfId + "/pause", {});
                    BK.toast(BK.t("editor.workflowPaused"), "success");
                    await loadAll(true);
                } catch (err) {
                    BK.toast(BrooklynApi.errMessage(err), "error");
                }
            }
            /* ---------------- Dynamic Run Test ---------------- */
            function prettyJson(v) {
                try {
                    return JSON.stringify(v, null, 2);
                } catch (e) {
                    return String(v);
                }
            }
            function warningLabel(code) {
                var v = BK.t("test.warn." + code);
                return v === "test.warn." + code ? code : v;
            }
            function testReady() {
                return (
                    !!trigger.value && steps.value.length > 0 && !dirtyAny.value
                );
            }
            function openTest() {
                testError.value = "";
                testErrorCode.value = "";
                testSuggestedMode.value = "";
                testOpen.value = true;
            }
            function closeTest() {
                if (!testBusy.value) testOpen.value = false;
            }
            function setTestMode(m) {
                testMode.value = m;
                testPreview.value = null;
                testResult.value = null;
                testError.value = "";
                testErrorCode.value = "";
                testSuggestedMode.value = "";
                if (m === "custom" && !testCustom.value.trim()) seedCustom();
                validateCustom();
            }
            function seedCustom() {
                var root = {};
                (triggerVariables.value || []).forEach(function (v) {
                    if (!v.path) return;
                    var parts = String(v.path).split(".");
                    var cur = root;
                    parts.forEach(function (part, i) {
                        if (i === parts.length - 1) {
                            var t = (v.type || "string").toLowerCase();
                            cur[part] =
                                t === "integer" || t === "number"
                                    ? 1
                                    : t === "boolean"
                                      ? true
                                      : t === "object"
                                        ? {}
                                        : t === "array"
                                          ? []
                                          : /email/.test(part)
                                            ? "you@example.com"
                                            : "Test value";
                        } else {
                            if (!cur[part] || typeof cur[part] !== "object")
                                cur[part] = {};
                            cur = cur[part];
                        }
                    });
                });
                testCustom.value = prettyJson(root);
            }
            function validateCustom() {
                if (testMode.value !== "custom") {
                    testCustomError.value = "";
                    return true;
                }
                var text = testCustom.value.trim();
                if (!text) {
                    testCustomError.value = BK.t("test.customEmpty");
                    return false;
                }
                var parsed;
                try {
                    parsed = JSON.parse(text);
                } catch (e) {
                    testCustomError.value = BK.t("test.customInvalid", {
                        msg: e.message,
                    });
                    return false;
                }
                if (
                    !parsed ||
                    typeof parsed !== "object" ||
                    Array.isArray(parsed)
                ) {
                    testCustomError.value = BK.t("test.customNotObject");
                    return false;
                }
                if (new Blob([text]).size > 65536) {
                    testCustomError.value = BK.t("test.customTooBig");
                    return false;
                }
                testCustomError.value = "";
                return true;
            }
            function onCustomInput() {
                testPreview.value = null;
                testResult.value = null;
                testError.value = "";
                testErrorCode.value = "";
                testSuggestedMode.value = "";
                validateCustom();
            }
            function formatCustom() {
                if (!validateCustom()) return;
                testCustom.value = prettyJson(JSON.parse(testCustom.value));
            }
            function testBody() {
                if (testMode.value === "custom") {
                    if (!validateCustom()) return null;
                    return {
                        mode: "custom",
                        payload: JSON.parse(testCustom.value),
                    };
                }
                return { mode: testMode.value };
            }
            function handleTestError(err) {
                var body = (err && err.body) || {};
                testErrorCode.value = BrooklynApi.errCode(err) || "";
                testError.value = BrooklynApi.errMessage(err);
                var ctx = body.context || {};
                if (ctx.field)
                    testError.value += BK.t("test.missingField", {
                        field: ctx.field,
                    });
                testSuggestedMode.value = ctx.suggested_mode || "";
            }
            async function loadSampleIntoCustom() {
                if (!testReady() || testBusy.value) return;
                testBusy.value = "preview";
                testError.value = "";
                testErrorCode.value = "";
                testSuggestedMode.value = "";
                try {
                    var res = await BrooklynApi.post(
                        "/workflows/" + wfId + "/test-run/preview",
                        { mode: "sample" },
                    );
                    var pv = dataOf(res);
                    testCustom.value = prettyJson((pv && pv.payload) || {});
                    testMode.value = "custom";
                    validateCustom();
                    testBusy.value = "";
                    await previewTest();
                } catch (err) {
                    handleTestError(err);
                    testBusy.value = "";
                }
            }
            async function previewTest() {
                if (!testReady() || testBusy.value) return;
                var body = testBody();
                if (!body) return;
                testBusy.value = "preview";
                testError.value = "";
                testErrorCode.value = "";
                testSuggestedMode.value = "";
                testResult.value = null;
                try {
                    var res = await BrooklynApi.post(
                        "/workflows/" + wfId + "/test-run/preview",
                        body,
                    );
                    testPreview.value = dataOf(res);
                } catch (err) {
                    handleTestError(err);
                }
                testBusy.value = "";
            }
            async function runTest() {
                if (!testReady() || testBusy.value) return;
                var body = testBody();
                if (!body) return;
                var warnings =
                    (testPreview.value && testPreview.value.warnings) || [];
                var detail =
                    testMode.value === "latest"
                        ? BK.t("test.confirmLatest")
                        : testMode.value === "sample"
                          ? BK.t("test.confirmSample")
                          : BK.t("test.confirmCustom");
                var ok = await BK.confirmDialog({
                    title: BK.t("test.confirmTitle"),
                    body:
                        BK.t("test.confirmReal") +
                        detail +
                        (testPreview.value
                            ? warnings.length
                                ? BK.t("test.confirmWarnings", {
                                      n: warnings.length,
                                  })
                                : BK.t("test.confirmNoWarnings")
                            : BK.t("test.confirmNotPreviewed")) +
                        BK.t("test.confirmTail"),
                    okLabel: BK.t("test.run"),
                    danger: true,
                });
                if (!ok) return;
                testBusy.value = "run";
                testError.value = "";
                testErrorCode.value = "";
                testSuggestedMode.value = "";
                try {
                    var res = await BrooklynApi.post(
                        "/workflows/" + wfId + "/test-run",
                        body,
                    );
                    var data = dataOf(res) || {};
                    testResult.value = data;
                    if (data.test) testPreview.value = data.test;
                    var ex = data.execution || {};
                    BK.toast(
                        BK.t("test.toastExecution", {
                            id: ex.id,
                            status: ex.status
                                ? BK.statusLabel(ex.status)
                                : BK.t("test.started"),
                        }),
                        ex.status === "failed" ? "error" : "success",
                    );
                    showExecutions.value = true;
                    await loadExecutions();
                } catch (err) {
                    handleTestError(err);
                }
                testBusy.value = "";
            }
            function copyJson(v, label) {
                var text = prettyJson(v);
                function done() {
                    BK.toast(BK.t("test.copied", { label: label }), "success");
                }
                function fallback() {
                    BK.toast(text, "info");
                }
                if (navigator.clipboard && navigator.clipboard.writeText)
                    navigator.clipboard.writeText(text).then(done, fallback);
                else fallback();
            }
            async function loadExecutions() {
                try {
                    var res = await BrooklynApi.get(
                        "/workflows/" + wfId + "/executions?limit=20",
                    );
                    executions.value = dataOf(res) || [];
                } catch (e) {
                    executions.value = [];
                }
            }
            function toggleExecutions() {
                showExecutions.value = !showExecutions.value;
                if (showExecutions.value) loadExecutions();
            }
            function zoomBy(d) {
                zoom.value = Math.min(
                    1.3,
                    Math.max(0.6, Math.round((zoom.value + d) * 100) / 100),
                );
            }

            function onLangChange() {
                varsCache = {};
                BK.fetchCatalog(true)
                    .then(function (c) {
                        catalog.value = c;
                    })
                    .catch(function () {});
                BK.fetchConnections(true)
                    .then(function (c) {
                        connections.value = c;
                    })
                    .catch(function () {});
                loadVariables();
            }
            onMounted(function () {
                document.addEventListener("brooklynai:lang", onLangChange);
                loadAll(false);
                try {
                    if (
                        sessionStorage.getItem("brooklynai_open_test") ===
                        String(wfId)
                    ) {
                        sessionStorage.removeItem("brooklynai_open_test");
                        testOpen.value = true;
                    }
                } catch (e) {
                    /* storage unavailable */
                }
            });
            onUnmounted(function () {
                document.removeEventListener("brooklynai:lang", onLangChange);
            });

            return {
                loading: loading,
                loadError: loadError,
                loadStages: loadStages,
                resourcesLoading: resourcesLoading,
                workflow: workflow,
                catalog: catalog,
                connections: connections,
                selected: selected,
                triggerDraft: triggerDraft,
                stepDrafts: stepDrafts,
                addDraft: addDraft,
                goalDraft: goalDraft,
                variables: variables,
                varsLoading: varsLoading,
                validation: validation,
                validating: validating,
                executions: executions,
                showExecutions: showExecutions,
                zoom: zoom,
                pickBusy: pickBusy,
                saving: saving,
                testOpen: testOpen,
                testMode: testMode,
                testCustom: testCustom,
                testCustomError: testCustomError,
                testPreview: testPreview,
                testResult: testResult,
                testBusy: testBusy,
                testError: testError,
                testErrorCode: testErrorCode,
                testSuggestedMode: testSuggestedMode,
                fieldErrors: fieldErrors,
                drag: drag,
                menuPos: menuPos,
                steps: steps,
                trigger: trigger,
                stepLabels: stepLabels,
                triggerVariables: triggerVariables,
                intervalPresets: intervalPresets,
                setIntervalPreset: setIntervalPreset,
                selectedStep: selectedStep,
                dirtyAny: dirtyAny,
                triggerIntegrations: triggerIntegrations,
                triggerOptions: triggerOptions,
                actionIntegrations: actionIntegrations,
                actionOptions: actionOptions,
                triggerDef: triggerDef,
                stepDef: stepDef,
                addDef: addDef,
                connList: connList,
                connName: connName,
                resourceFor: resourceFor,
                stepDirty: stepDirty,
                triggerDirty: triggerDirty,
                stepStatus: stepStatus,
                triggerStatus: triggerStatus,
                selectGoal: selectGoal,
                selectTrigger: selectTrigger,
                selectStep: selectStep,
                selectAdd: selectAdd,
                onTriggerIntegrationChange: onTriggerIntegrationChange,
                onTriggerKeyChange: onTriggerKeyChange,
                onAddIntegrationChange: onAddIntegrationChange,
                onAddActionChange: onAddActionChange,
                connectCapability: connectCapability,
                saveGoal: saveGoal,
                saveTrigger: saveTrigger,
                removeTrigger: removeTrigger,
                saveStep: saveStep,
                deleteStep: deleteStep,
                addStep: addStep,
                startPicker: startPicker,
                onDragStart: onDragStart,
                onDragOver: onDragOver,
                onDrop: onDrop,
                onDragEnd: onDragEnd,
                moveStep: moveStep,
                validate: validate,
                activate: activate,
                pause: pause,
                toggleExecutions: toggleExecutions,
                zoomBy: zoomBy,
                openTest: openTest,
                closeTest: closeTest,
                setTestMode: setTestMode,
                onCustomInput: onCustomInput,
                formatCustom: formatCustom,
                loadSampleIntoCustom: loadSampleIntoCustom,
                previewTest: previewTest,
                runTest: runTest,
                prettyJson: prettyJson,
                warningLabel: warningLabel,
                copyJson: copyJson,
                testReady: testReady,
                igMeta: BK.igMeta,
                igName: BK.igName,
                nodeLabel: BK.nodeLabel,
                capabilityLabel: BK.capabilityLabel,
                statusClass: BK.statusClass,
                statusLabel: BK.statusLabel,
                fmtDate: BK.fmtDate,
                hasDriveConnection: BK.hasDriveConnection,
                LOGO_URL: BK.LOGO_URL,
                t: BK.t,
                langState: BK.langState,
                toggleLang: BK.toggleLang,
            };
        },
        template:
            '<div class="flex h-screen flex-col">' +
            '<div v-if="loading" class="canvas-bg relative grid flex-1 place-items-center overflow-hidden px-4">' +
            '<div class="w-full max-w-xl">' +
            '<RouteLoader :title="t(\'editor.buildingRoute\')" :stages="loadStages"></RouteLoader>' +
            '<div class="mt-8 flex items-center gap-3" aria-hidden="true"><div class="skel h-24 w-56 shrink-0"></div><div class="flow-line"></div><div class="skel h-24 w-56 shrink-0"></div><div class="flow-line"></div><div class="skel h-24 w-56 shrink-0"></div></div>' +
            "</div>" +
            "</div>" +
            '<div v-else-if="loadError" class="grid flex-1 place-items-center px-4"><div class="max-w-md rounded-2xl border border-red-500/40 bg-red-500/10 p-5 text-sm text-red-200">{{ loadError }}<div class="mt-3"><a href="#/workflows" class="font-semibold text-accent2 hover:underline">{{ t(\'editor.backToWorkflows\') }}</a></div></div></div>' +
            '<template v-else-if="workflow">' +
            /* top bar */
            '<header class="z-30 flex flex-wrap items-center gap-2 border-b border-line bg-panel/90 px-4 py-2.5 backdrop-blur">' +
            '<span class="logo-tile grid h-9 w-9 shrink-0 place-items-center overflow-hidden rounded-lg"><img :src="LOGO_URL" alt="BrooklynAI logo" class="brand-logo h-7 w-7"></span>' +
            '<a href="#/workflows" class="flex items-center gap-1.5 rounded-lg px-2 py-1.5 text-sm font-semibold text-zinc-400 hover:bg-white/5 hover:text-zinc-100"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m15 6-6 6 6 6"/></svg> {{ t(\'editor.flows\') }}</a>' +
            '<span class="text-zinc-600">/</span>' +
            '<button type="button" @click="selectGoal" class="max-w-[260px] truncate rounded-lg px-2 py-1.5 text-sm font-bold hover:bg-white/5">{{ workflow.name }}</button>' +
            "<span :class=\"['rounded-full border px-2 py-0.5 text-[11px] font-bold', statusClass(workflow.status)]\">{{ statusLabel(workflow.status) }}</span>" +
            '<span v-if="dirtyAny" class="rounded-full border border-amber-500/40 bg-amber-500/15 px-2.5 py-1 text-[11px] font-bold text-amber-300">{{ t(\'editor.changesUnsaved\') }}</span>' +
            "<span v-else-if=\"workflow.status !== 'active'\" class=\"rounded-full border border-zinc-500/30 bg-zinc-500/10 px-2.5 py-1 text-[11px] font-bold text-zinc-400\">{{ t('editor.savedNotLive') }}</span>" +
            '<div class="flex-1"></div>' +
            '<button type="button" @click="validate" :disabled="validating" class="rounded-xl border border-line px-3.5 py-2 text-sm font-semibold hover:bg-white/5 disabled:opacity-40"><span v-if="validating"><span class="spin"></span> {{ t(\'editor.checking\') }}</span><span v-else>{{ t(\'editor.validate\') }}</span></button>' +
            "<button type=\"button\" @click=\"toggleLang\" class=\"rounded-xl border border-line px-3.5 py-2 text-sm font-bold hover:bg-white/5\">{{ langState.lang === 'ar' ? 'English' : 'العربية' }}</button>" +
            '<button type="button" @click="openTest" class="rounded-xl border border-line px-3.5 py-2 text-sm font-semibold hover:bg-white/5">{{ t(\'editor.runTest\') }}</button>' +
            '<button v-if="workflow.status !== \'active\'" type="button" @click="activate" class="rounded-xl bg-white px-4 py-2 text-sm font-extrabold text-zinc-900 hover:bg-zinc-200">{{ t(\'editor.goLive\') }}</button>' +
            '<button v-else type="button" @click="pause" class="rounded-xl border border-amber-500/40 px-4 py-2 text-sm font-bold text-amber-300 hover:bg-amber-500/10">{{ t(\'editor.pause\') }}</button>' +
            "</header>" +
            '<div class="flex min-h-0 flex-1">' +
            /* canvas */
            '<section class="canvas-bg relative min-w-0 flex-1 overflow-auto" @click.self="selectGoal">' +
            '<div v-if="resourcesLoading" class="route-progress" role="status" :aria-label="t(\'editor.stageResources\')"><span></span></div>' +
            "<div class=\"w-max min-w-full px-6 pb-32 pt-8\" :style=\"{ transform: 'scale(' + zoom + ')', transformOrigin: 'top left' }\">" +
            /* goal card */
            '<div class="flex items-start gap-4">' +
            "<button type=\"button\" @click=\"selectGoal\" :class=\"['node-card node-in w-[340px] rounded-2xl border bg-panel2/95 p-4 text-left shadow-node', selected.kind === 'goal' ? 'selected border-accent/70' : 'border-line']\">" +
            '<p class="flex items-center gap-2 text-[13px] font-bold text-zinc-300"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9Z"/><path d="M14 3v6h6"/></svg> {{ t(\'editor.goal\') }}</p>' +
            "<p class=\"mt-2 line-clamp-2 text-sm text-zinc-500\">{{ workflow.description || t('editor.purposeOfFlow') }}</p>" +
            "</button>" +
            "<div class=\"hidden pt-2 text-xs leading-relaxed text-zinc-500 lg:block\">{{ t('editor.routeCaption') }}<br><span class=\"text-zinc-600\">{{ t('editor.routeSub') }}</span></div>" +
            "</div>" +
            /* horizontal route: trigger left, actions right */
            '<div class="mt-12 flex items-center" dir="ltr">' +
            '<div class="node-in w-[340px] shrink-0">' +
            '<div class="mb-2 flex items-center gap-2 px-1">' +
            '<span class="station-dot trigger"></span>' +
            "<span class=\"text-xs font-bold text-zinc-300\">{{ t('common.trigger') }}</span>" +
            "<span class=\"rounded-full bg-white/10 border border-line px-2 py-0.5 text-[11px] font-semibold text-zinc-400\">{{ trigger && trigger.interval_minutes ? t('editor.everyMin', { n: trigger.interval_minutes }) : t('editor.poll') }}</span>" +
            "<span :class=\"['rounded-full border px-2 py-0.5 text-[11px] font-bold', triggerStatus().cls]\">{{ triggerStatus().label }}</span>" +
            '<span class="flex-1"></span>' +
            '<button type="button" @click.stop="openTest" :title="t(\'editor.runTest\')" class="grid h-7 w-7 place-items-center rounded-lg text-zinc-400 hover:bg-white/10 hover:text-zinc-100"><svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor"><path d="M7 4.5v15l13-7.5Z"/></svg></button>' +
            "</div>" +
            "<button type=\"button\" @click=\"selectTrigger\" :class=\"['node-card w-full rounded-2xl border bg-panel2 p-4 text-left shadow-node', selected.kind === 'trigger' ? 'selected border-accent/70' : 'border-line']\">" +
            '<span class="flex items-center gap-3">' +
            '<span v-if="trigger" class="app-logo-tile grid h-11 w-11 shrink-0 place-items-center rounded-xl"><img :src="igMeta(trigger.integration_key).icon" :alt="igName(catalog, trigger.integration_key) + \' logo\'" class="app-logo"></span>' +
            '<span v-else class="grid h-10 w-10 shrink-0 place-items-center rounded-xl border border-dashed border-zinc-600 text-zinc-500">+</span>' +
            '<span class="min-w-0 flex-1">' +
            "<span class=\"block truncate text-[15px] font-bold\">{{ trigger ? nodeLabel(catalog, trigger.integration_key, trigger.trigger_key, 'trigger') : t('editor.addTrigger') }}</span>" +
            "<span class=\"block truncate text-xs text-zinc-500\">{{ trigger ? (igName(catalog, trigger.integration_key) + ' · ' + connName(trigger.connection_id)) : t('editor.chooseStart') }}</span>" +
            "</span>" +
            "</span>" +
            "</button>" +
            "</div>" +
            /* steps */
            '<template v-for="(s, idx) in steps" :key="s.position">' +
            '<div class="flow-line"></div>' +
            '<div class="node-in relative w-[340px] shrink-0" :style="{ animationDelay: (idx * 40) + \'ms\' }">' +
            '<div class="mb-2 flex items-center gap-2 px-1"><span class="station-dot"></span><span class="text-xs font-bold text-zinc-300">{{ t(\'common.step\') }} {{ s.position }}</span></div>' +
            '<div :draggable="true" @dragstart="onDragStart($event, s.position)" @dragover="onDragOver($event, s.position)" @drop="onDrop($event, s.position)" @dragend="onDragEnd" ' +
            ":class=\"['node-card rounded-2xl border bg-panel2 p-4 shadow-node', selected.kind === 'step' && selected.position === s.position ? 'selected border-accent/70' : 'border-line', drag.from === s.position ? 'dragging' : '', drag.over === s.position && !drag.after ? 'drop-before' : '', drag.over === s.position && drag.after ? 'drop-after' : '']\">" +
            '<div class="flex items-center gap-3">' +
            '<span class="drag-handle shrink-0 text-zinc-600" :title="t(\'editor.moveLeft\') + \' / \' + t(\'editor.moveRight\')"><svg width="14" height="18" viewBox="0 0 14 18" fill="currentColor"><circle cx="4" cy="3" r="1.6"/><circle cx="10" cy="3" r="1.6"/><circle cx="4" cy="9" r="1.6"/><circle cx="10" cy="9" r="1.6"/><circle cx="4" cy="15" r="1.6"/><circle cx="10" cy="15" r="1.6"/></svg></span>' +
            '<button type="button" @click="selectStep(s.position)" class="flex min-w-0 flex-1 items-center gap-3 text-left">' +
            '<span class="app-logo-tile grid h-11 w-11 shrink-0 place-items-center rounded-xl"><img :src="igMeta(s.integration_key).icon" :alt="igName(catalog, s.integration_key) + \' logo\'" class="app-logo"></span>' +
            '<span class="min-w-0 flex-1">' +
            "<span class=\"block truncate text-[15px] font-bold\">{{ nodeLabel(catalog, s.integration_key, s.action_key, 'action') }}</span>" +
            "<span class=\"block truncate text-xs text-zinc-500\">{{ t('common.step') }} {{ s.position }} · {{ igName(catalog, s.integration_key) }} · {{ connName(s.connection_id) }}</span>" +
            "</span>" +
            "</button>" +
            "<span :class=\"['shrink-0 rounded-full border px-2 py-0.5 text-[11px] font-bold', stepStatus(s).cls]\">{{ stepStatus(s).label }}</span>" +
            '<span class="relative shrink-0">' +
            '<button type="button" @click.stop="menuPos = menuPos === s.position ? null : s.position" class="grid h-8 w-8 place-items-center rounded-lg text-zinc-400 hover:bg-white/10 hover:text-zinc-100"><svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg></button>' +
            '<span v-if="menuPos === s.position" class="pop-in absolute right-0 top-9 z-40 block w-44 rounded-xl border border-line bg-panel2 p-1.5 shadow-pop">' +
            '<button type="button" @click="moveStep(s.position, -1); menuPos = null" class="block w-full rounded-lg px-3 py-2 text-left text-sm hover:bg-white/5">{{ t(\'editor.moveLeft\') }}</button>' +
            '<button type="button" @click="moveStep(s.position, 1); menuPos = null" class="block w-full rounded-lg px-3 py-2 text-left text-sm hover:bg-white/5">{{ t(\'editor.moveRight\') }}</button>' +
            '<button type="button" @click="selectStep(s.position)" class="block w-full rounded-lg px-3 py-2 text-left text-sm hover:bg-white/5">{{ t(\'editor.configure\') }}</button>' +
            '<button type="button" @click="deleteStep(s.position); menuPos = null" class="block w-full rounded-lg px-3 py-2 text-left text-sm text-red-300 hover:bg-red-500/10">{{ t(\'editor.deleteStep\') }}</button>' +
            "</span>" +
            "</span>" +
            "</div>" +
            "</div>" +
            "</div>" +
            "</template>" +
            '<div class="flow-line dashed"></div>' +
            '<div class="flex shrink-0 flex-col items-center">' +
            "<button type=\"button\" @click=\"selectAdd\" :class=\"['grid h-14 w-14 place-items-center rounded-full border text-2xl shadow-node transition', selected.kind === 'add' ? 'border-accent/70 bg-accent/20 text-accent2' : 'border-line bg-panel2 text-zinc-300 hover:border-white/25']\" :title=\"t('editor.addStepTitle')\">+</button>" +
            "<p class=\"mt-2 text-xs text-zinc-600\">{{ t('editor.addStep') }}</p>" +
            "</div>" +
            "</div>" +
            "</div>" +
            /* bottom toolbar */
            '<div class="pointer-events-none sticky bottom-5 left-1/2 flex w-max -translate-x-1/2 justify-center">' +
            '<div class="pointer-events-auto flex items-center gap-1 rounded-2xl border border-line bg-panel2/95 p-1.5 shadow-pop backdrop-blur">' +
            '<button type="button" @click="validate" class="rounded-xl px-3 py-1.5 text-xs font-bold text-accent2 hover:bg-white/5">{{ t(\'editor.validate\') }}</button>' +
            '<span class="h-5 w-px bg-white/10"></span>' +
            '<button type="button" @click="zoomBy(-0.1)" class="grid h-8 w-8 place-items-center rounded-lg text-zinc-300 hover:bg-white/5">−</button>' +
            '<span class="w-12 text-center text-xs font-semibold text-zinc-400">{{ Math.round(zoom * 100) }}%</span>' +
            '<button type="button" @click="zoomBy(0.1)" class="grid h-8 w-8 place-items-center rounded-lg text-zinc-300 hover:bg-white/5">+</button>' +
            '<span class="h-5 w-px bg-white/10"></span>' +
            "<button type=\"button\" @click=\"toggleExecutions\" :class=\"['rounded-xl px-3 py-1.5 text-xs font-bold hover:bg-white/5', showExecutions ? 'text-accent2' : 'text-zinc-300']\">{{ t('editor.executions') }}</button>" +
            "</div>" +
            "</div>" +
            "</section>" +
            /* config drawer */
            '<aside class="drawer-in fixed inset-x-0 bottom-0 z-40 max-h-[68vh] shrink-0 overflow-y-auto border-t border-line bg-panel shadow-pop md:static md:max-h-none md:w-[410px] md:border-l md:border-t-0 md:shadow-none">' +
            /* goal drawer */
            '<div v-if="selected.kind === \'goal\'" class="p-5">' +
            "<h2 class=\"text-base font-extrabold\">{{ t('editor.workflowGoal') }}</h2>" +
            "<p class=\"mb-4 text-xs text-zinc-500\">{{ t('editor.goalSub') }}</p>" +
            "<label class=\"mb-1.5 block text-[13px] font-semibold\">{{ t('editor.name') }}</label>" +
            '<input v-model="goalDraft.name" class="w-full rounded-xl border border-line bg-ink/60 px-3 py-2.5 text-sm outline-none focus:border-accent/60">' +
            '<p v-if="fieldErrors.name" class="mt-1 text-xs text-red-300">{{ fieldErrors.name }}</p>' +
            "<label class=\"mb-1.5 mt-4 block text-[13px] font-semibold\">{{ t('editor.purposeLabel') }}</label>" +
            '<textarea v-model="goalDraft.description" rows="4" class="w-full rounded-xl border border-line bg-ink/60 px-3 py-2.5 text-sm outline-none focus:border-accent/60" :placeholder="t(\'editor.purposePlaceholder\')" ></textarea>' +
            '<button type="button" @click="saveGoal" :disabled="saving" class="mt-4 w-full rounded-xl bg-accent py-2.5 text-sm font-bold text-white hover:bg-accent/85 disabled:opacity-40">{{ t(\'editor.saveGoal\') }}</button>' +
            '<dl class="mt-6 space-y-2.5 text-sm">' +
            '<div class="flex justify-between"><dt class="text-zinc-500">{{ t(\'editor.status\') }}</dt><dd><span :class="[\'rounded-full border px-2 py-0.5 text-[11px] font-bold\', statusClass(workflow.status)]">{{ statusLabel(workflow.status) }}</span></dd></div>' +
            '<div class="flex justify-between"><dt class="text-zinc-500">{{ t(\'editor.steps\') }}</dt><dd class="font-semibold">{{ steps.length }}</dd></div>' +
            '<div class="flex justify-between"><dt class="text-zinc-500">{{ t(\'editor.updated\') }}</dt><dd class="font-semibold">{{ fmtDate(workflow.updated_at) }}</dd></div>' +
            "</dl>" +
            "<div class=\"mt-6 rounded-xl border border-line bg-ink/40 p-3 text-xs leading-relaxed text-zinc-500\">{{ t('editor.goalHint') }}</div>" +
            "</div>" +
            /* trigger drawer */
            '<div v-else-if="selected.kind === \'trigger\'" class="p-5">' +
            "<h2 class=\"text-base font-extrabold\">{{ trigger ? t('editor.editTrigger') : t('editor.addTriggerBtn') }}</h2>" +
            "<p class=\"mb-4 text-xs text-zinc-500\">{{ t('editor.triggerSub') }}</p>" +
            "<label class=\"mb-1.5 block text-[13px] font-semibold\">{{ t('editor.integration') }}</label>" +
            '<select v-model="triggerDraft.integration_key" @change="onTriggerIntegrationChange" class="mb-4 w-full rounded-xl border border-line bg-ink/60 px-3 py-2.5 text-sm outline-none focus:border-accent/60">' +
            '<option v-for="i in triggerIntegrations" :key="i.integration_key" :value="i.integration_key">{{ i.name || i.integration_key }}</option>' +
            "</select>" +
            "<label class=\"mb-1.5 block text-[13px] font-semibold\">{{ t('common.trigger') }}</label>" +
            '<select v-model="triggerDraft.trigger_key" @change="onTriggerKeyChange" class="mb-4 w-full rounded-xl border border-line bg-ink/60 px-3 py-2.5 text-sm outline-none focus:border-accent/60">' +
            '<option v-for="t in triggerOptions" :key="t.trigger_key" :value="t.trigger_key">{{ t.label || t.trigger_key }}</option>' +
            "</select>" +
            '<p v-if="triggerDef() && triggerDef().description" class="mb-4 text-xs leading-relaxed text-zinc-500">{{ triggerDef().description }}</p>' +
            "<label class=\"mb-1.5 block text-[13px] font-semibold\">{{ t('editor.connection') }}</label>" +
            '<select v-model="triggerDraft.connection_id" class="mb-3 w-full rounded-xl border border-line bg-ink/60 px-3 py-2.5 text-sm outline-none focus:border-accent/60">' +
            "<option value=\"\">{{ t('editor.noneOption') }}</option>" +
            '<option v-for="c in connList(triggerDef() ? triggerDef().capability : null)" :key="c.id" :value="c.id">{{ c.email || (\'#\' + c.id) }} ({{ (c.capabilities || []).join(\', \') }})</option>' +
            "</select>" +
            '<ConnGuard :capability="triggerDef() ? triggerDef().capability : null" :label="triggerDef() ? (triggerDef().label || triggerDef().trigger_key) : t(\'guard.thisTrigger\')" :has-capable="!triggerDef() || !triggerDef().capability || connList(triggerDef().capability).length > 0" @connect="connectCapability"></ConnGuard>' +
            "<label class=\"mb-1.5 block text-[13px] font-semibold\">{{ t('editor.pollInterval') }}</label>" +
            '<input v-model="triggerDraft.interval_minutes" type="number" min="1" max="1440" placeholder="5" class="mb-1 w-full rounded-xl border border-line bg-ink/60 px-3 py-2.5 text-sm outline-none focus:border-accent/60">' +
            "<p class=\"mb-2 text-[11px] text-zinc-500\">{{ t('editor.pollIntervalHint') }}</p>" +
            '<div class="mb-4 flex flex-wrap gap-2">' +
            '<button v-for="p in intervalPresets" :key="p.value" type="button" @click="setIntervalPreset(p.value)" :class="[\'preset-chip rounded-full border px-3 py-1.5 text-xs font-bold\', String(triggerDraft.interval_minutes) === String(p.value) ? \'border-accent/70 bg-accent/15 text-accent2\' : \'border-line bg-white/[0.03] text-zinc-300 hover:border-route/50\']">{{ t(p.labelKey) }}<span class="ms-1 font-medium text-zinc-500">{{ t(p.noteKey) }}</span></button>' +
            "</div>" +
            "<p class=\"mb-4 text-[11px] leading-relaxed text-zinc-600\">{{ t('editor.pollRecommended') }}</p>" +
            '<VariablesPanel mode="outputs" :title="t(\'editor.triggerValuesTitle\')" :subtitle="t(\'editor.triggerValuesSub\')" :variables="triggerVariables" :step-labels="stepLabels" :loading="varsLoading" :note="!trigger ? t(\'editor.saveTriggerFirstValues\') : (triggerDirty() ? t(\'editor.savedTriggerValues\') : \'\')"></VariablesPanel>' +
            '<FieldInput v-for="(def, key) in (triggerDef() ? triggerDef().config || {} : {})" :key="key" :def="def" :field-key="key" :integration-key="triggerDraft.integration_key" :node-key="triggerDraft.trigger_key" v-model="triggerDraft.config[key]" :variables="[]" :resource-name="resourceFor(\'trigger\', null, key).name" :resource-error="resourceFor(\'trigger\', null, key).error" :pick-busy="pickBusy === key" :can-pick="!!trigger && hasDriveConnection(connections)" :error="fieldErrors[key] || \'\'" @pick="startPicker"></FieldInput>' +
            '<p v-if="triggerDef() && Object.values(triggerDef().config || {}).some(function (d) { return d.picker; }) && !trigger" class="mb-3 text-xs text-amber-300">{{ t(\'editor.saveTriggerFirstPick\') }}</p>' +
            '<button type="button" @click="saveTrigger" :disabled="saving || (triggerDef() && triggerDef().capability && !connList(triggerDef().capability).length)" class="w-full rounded-xl bg-accent py-2.5 text-sm font-bold text-white hover:bg-accent/85 disabled:opacity-40">{{ trigger ? t(\'editor.saveTrigger\') : t(\'editor.addTriggerBtn\') }}</button>' +
            '<button v-if="trigger" type="button" @click="removeTrigger" class="mt-2 w-full rounded-xl border border-red-500/30 py-2.5 text-sm font-semibold text-red-300 hover:bg-red-500/10">{{ t(\'editor.removeTrigger\') }}</button>' +
            "</div>" +
            /* step drawer */
            '<div v-else-if="selected.kind === \'step\' && selectedStep" class="p-5">' +
            '<div class="mb-1 flex items-center gap-3">' +
            '<span class="app-logo-tile grid h-11 w-11 shrink-0 place-items-center rounded-xl"><img :src="igMeta(selectedStep.integration_key).icon" :alt="igName(catalog, selectedStep.integration_key) + \' logo\'" class="app-logo"></span>' +
            '<div class="min-w-0"><h2 class="truncate text-base font-extrabold">{{ nodeLabel(catalog, selectedStep.integration_key, selectedStep.action_key, \'action\') }}</h2><p class="text-xs text-zinc-500">{{ t(\'common.step\') }} {{ selectedStep.position }} · {{ igName(catalog, selectedStep.integration_key) }}</p></div>' +
            "</div>" +
            '<p v-if="stepDef(selectedStep) && stepDef(selectedStep).description" class="mb-4 mt-2 text-xs leading-relaxed text-zinc-500">{{ stepDef(selectedStep).description }}</p>' +
            '<div v-if="stepDef(selectedStep) && stepDef(selectedStep).executable === false" class="mb-4 rounded-xl border border-red-500/40 bg-red-500/10 px-3 py-2.5 text-sm text-red-200">{{ t(\'editor.notImplementedBanner\') }}</div>' +
            "<label class=\"mb-1.5 block text-[13px] font-semibold\">{{ t('editor.connection') }}</label>" +
            '<select v-model="stepDrafts[selectedStep.position].connection_id" class="mb-3 w-full rounded-xl border border-line bg-ink/60 px-3 py-2.5 text-sm outline-none focus:border-accent/60">' +
            "<option value=\"\">{{ t('editor.noneOption') }}</option>" +
            '<option v-for="c in connList(stepDef(selectedStep) ? stepDef(selectedStep).capability : null)" :key="c.id" :value="c.id">{{ c.email || (\'#\' + c.id) }} ({{ (c.capabilities || []).join(\', \') }})</option>' +
            "</select>" +
            '<ConnGuard :capability="stepDef(selectedStep) ? stepDef(selectedStep).capability : null" :label="stepDef(selectedStep) ? (stepDef(selectedStep).label || stepDef(selectedStep).action_key) : t(\'guard.thisAction\')" :has-capable="!stepDef(selectedStep) || !stepDef(selectedStep).capability || connList(stepDef(selectedStep).capability).length > 0" @connect="connectCapability"></ConnGuard>' +
            '<VariablesPanel mode="insert" :title="t(\'editor.pickValueStep\')" :subtitle="t(\'editor.pickValueSub\')" :variables="variables" :step-labels="stepLabels" :loading="varsLoading"></VariablesPanel>' +
            '<FieldInput v-for="(def, key) in (stepDef(selectedStep) ? stepDef(selectedStep).config || {} : {})" :key="key" :def="def" :field-key="key" :integration-key="selectedStep.integration_key" :node-key="selectedStep.action_key" v-model="stepDrafts[selectedStep.position].config[key]" :variables="variables" :step-labels="stepLabels" :resource-name="resourceFor(\'action\', selectedStep.position, key).name" :resource-error="resourceFor(\'action\', selectedStep.position, key).error" :pick-busy="pickBusy === key" :can-pick="hasDriveConnection(connections)" :error="fieldErrors[key] || \'\'" @pick="startPicker"></FieldInput>' +
            '<p v-if="stepDef(selectedStep) && !Object.keys(stepDef(selectedStep).config || {}).length" class="mb-4 text-sm text-zinc-500">{{ t(\'editor.noConfigFields\') }}</p>' +
            '<button type="button" @click="saveStep" :disabled="saving || (stepDef(selectedStep) && stepDef(selectedStep).capability && !connList(stepDef(selectedStep).capability).length)" class="w-full rounded-xl bg-accent py-2.5 text-sm font-bold text-white hover:bg-accent/85 disabled:opacity-40">{{ t(\'editor.saveStep\', { n: selectedStep.position }) }}</button>' +
            '<div class="mt-2 grid grid-cols-2 gap-2">' +
            '<button type="button" @click="moveStep(selectedStep.position, -1)" class="rounded-xl border border-line py-2 text-sm font-semibold hover:bg-white/5">{{ t(\'editor.moveLeft\') }}</button>' +
            '<button type="button" @click="moveStep(selectedStep.position, 1)" class="rounded-xl border border-line py-2 text-sm font-semibold hover:bg-white/5">{{ t(\'editor.moveRight\') }}</button>' +
            "</div>" +
            '<button type="button" @click="deleteStep(selectedStep.position)" class="mt-2 w-full rounded-xl border border-red-500/30 py-2.5 text-sm font-semibold text-red-300 hover:bg-red-500/10">{{ t(\'editor.deleteStep\') }}</button>' +
            "</div>" +
            /* add-step drawer */
            '<div v-else-if="selected.kind === \'add\'" class="p-5">' +
            "<h2 class=\"text-base font-extrabold\">{{ t('editor.addStepTitle') }}</h2>" +
            "<p class=\"mb-4 text-xs text-zinc-500\">{{ t('editor.addStepSub') }}</p>" +
            "<label class=\"mb-1.5 block text-[13px] font-semibold\">{{ t('editor.integration') }}</label>" +
            '<select v-model="addDraft.integration_key" @change="onAddIntegrationChange" class="mb-4 w-full rounded-xl border border-line bg-ink/60 px-3 py-2.5 text-sm outline-none focus:border-accent/60">' +
            '<option v-for="i in actionIntegrations" :key="i.integration_key" :value="i.integration_key">{{ i.name || i.integration_key }}</option>' +
            "</select>" +
            "<label class=\"mb-1.5 block text-[13px] font-semibold\">{{ t('editor.action') }}</label>" +
            '<select v-model="addDraft.action_key" @change="onAddActionChange" class="mb-4 w-full rounded-xl border border-line bg-ink/60 px-3 py-2.5 text-sm outline-none focus:border-accent/60">' +
            '<option v-for="a in actionOptions" :key="a.action_key" :value="a.action_key">{{ a.label || a.action_key }}</option>' +
            "</select>" +
            '<p v-if="addDef() && addDef().description" class="mb-4 text-xs leading-relaxed text-zinc-500">{{ addDef().description }}</p>' +
            "<label class=\"mb-1.5 block text-[13px] font-semibold\">{{ t('editor.connection') }}</label>" +
            '<select v-model="addDraft.connection_id" class="mb-3 w-full rounded-xl border border-line bg-ink/60 px-3 py-2.5 text-sm outline-none focus:border-accent/60">' +
            "<option value=\"\">{{ t('editor.noneOption') }}</option>" +
            '<option v-for="c in connList(addDef() ? addDef().capability : null)" :key="c.id" :value="c.id">{{ c.email || (\'#\' + c.id) }} ({{ (c.capabilities || []).join(\', \') }})</option>' +
            "</select>" +
            '<ConnGuard :capability="addDef() ? addDef().capability : null" :label="addDef() ? (addDef().label || addDef().action_key) : t(\'guard.thisAction\')" :has-capable="!addDef() || !addDef().capability || connList(addDef().capability).length > 0" @connect="connectCapability"></ConnGuard>' +
            '<VariablesPanel mode="insert" :title="t(\'editor.pickValueNewStep\')" :subtitle="t(\'editor.pickValueSub\')" :variables="variables" :step-labels="stepLabels" :loading="varsLoading"></VariablesPanel>' +
            '<FieldInput v-for="(def, key) in (addDef() ? addDef().config || {} : {})" :key="key" :def="def" :field-key="key" :integration-key="addDraft.integration_key" :node-key="addDraft.action_key" v-model="addDraft.config[key]" :variables="variables" :step-labels="stepLabels" :can-pick="false" :error="fieldErrors[key] || \'\'" @pick="startPicker"></FieldInput>' +
            '<p v-if="addDef() && Object.values(addDef().config || {}).some(function (d) { return d.picker; })" class="mb-3 text-xs text-amber-300">{{ t(\'editor.addStepFirstPick\') }}</p>' +
            '<button type="button" @click="addStep" :disabled="saving || (addDef() && addDef().capability && !connList(addDef().capability).length)" class="w-full rounded-xl bg-accent py-2.5 text-sm font-bold text-white hover:bg-accent/85 disabled:opacity-40">{{ t(\'editor.addStep\') }}</button>' +
            "</div>" +
            /* validation results */
            '<div v-if="validation" class="border-t border-line p-5">' +
            "<div v-if=\"validation.valid\" class=\"rounded-xl border border-emerald-500/40 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-100\"><strong>{{ t('editor.validTitle') }}</strong> {{ t('editor.validBody') }}</div>" +
            '<div v-else class="rounded-xl border border-red-500/40 bg-red-500/10 px-4 py-3">' +
            "<p class=\"text-sm font-bold text-red-100\">{{ t('editor.invalidTitle', { n: (validation.errors || []).length }) }}</p>" +
            '<ul class="mt-2 space-y-2">' +
            '<li v-for="(e, i) in (validation.errors || [])" :key="i" class="text-xs leading-relaxed text-red-200"><span class="font-mono text-red-300">{{ e.location }}</span> · <span class="font-mono">{{ e.code }}</span><br>{{ e.message }}</li>' +
            "</ul>" +
            "</div>" +
            "</div>" +
            /* executions panel */
            '<div v-if="showExecutions" class="border-t border-line p-5">' +
            "<h3 class=\"mb-3 text-sm font-extrabold\">{{ t('editor.recentExecutions') }}</h3>" +
            '<p v-if="!executions.length" class="text-sm text-zinc-500">{{ t(\'editor.noExecutions\') }}</p>' +
            '<a v-for="e in executions" :key="e.id" :href="\'#/executions/\' + e.id" class="flex items-center gap-2 rounded-xl px-3 py-2.5 hover:bg-white/5">' +
            '<span class="font-mono text-xs text-zinc-400">#{{ e.id }}</span>' +
            "<span :class=\"['rounded-full border px-2 py-0.5 text-[11px] font-bold', statusClass(e.status)]\">{{ statusLabel(e.status) }}</span>" +
            "<span v-if=\"e.trigger_source === 'test'\" class=\"rounded-full border border-cyan-500/40 bg-cyan-500/10 px-2 py-0.5 text-[11px] font-bold text-cyan-300\">{{ t('status.test') }}</span>" +
            '<span class="flex-1"></span><span class="text-[11px] text-zinc-500">{{ fmtDate(e.created_at) }}</span>' +
            "</a>" +
            "</div>" +
            "</aside>" +
            "</div>" +
            /* Dynamic Run Test dialog */
            '<div v-if="testOpen" class="fixed inset-0 z-50 grid place-items-center bg-black/65 p-4" @click.self="closeTest">' +
            '<div class="pop-in max-h-[92vh] w-full max-w-3xl overflow-y-auto rounded-2xl border border-line bg-panel shadow-pop" role="dialog" aria-modal="true" :aria-label="t(\'test.title\')" >' +
            '<div class="flex items-start gap-3 border-b border-line p-5">' +
            '<span class="logo-tile grid h-10 w-10 shrink-0 place-items-center overflow-hidden rounded-lg"><img :src="LOGO_URL" alt="BrooklynAI logo" class="brand-logo h-8 w-8"></span>' +
            '<div class="min-w-0 flex-1"><h2 class="text-lg font-extrabold">{{ t(\'test.title\') }}</h2><p class="text-xs text-zinc-500">{{ workflow.name }} · {{ statusLabel(workflow.status) }} · {{ t(\'test.sub\') }}</p></div>' +
            '<button type="button" @click="closeTest" :disabled="!!testBusy" class="grid h-8 w-8 shrink-0 place-items-center rounded-lg text-zinc-400 hover:bg-white/10 hover:text-zinc-100 disabled:opacity-40" :aria-label="t(\'common.close\')">✕</button>' +
            "</div>" +
            '<div class="space-y-4 p-5">' +
            "<div class=\"rounded-xl border border-amber-500/40 bg-amber-500/10 px-4 py-3 text-sm text-amber-100\"><strong>{{ t('test.realStrong') }}</strong>{{ t('test.realBody') }}</div>" +
            "<div v-if=\"dirtyAny\" class=\"rounded-xl border border-red-500/40 bg-red-500/10 px-4 py-3 text-sm text-red-100\"><strong>{{ t('test.unsavedStrong') }}</strong>{{ t('test.unsavedBody') }}</div>" +
            "<div v-else-if=\"!trigger || !steps.length\" class=\"rounded-xl border border-red-500/40 bg-red-500/10 px-4 py-3 text-sm text-red-100\"><strong>{{ t('test.notTestableStrong') }}</strong>{{ t('test.notTestableBody') }}</div>" +
            '<div class="grid gap-2 sm:grid-cols-3">' +
            "<button type=\"button\" @click=\"setTestMode('latest')\" :class=\"['test-mode-card rounded-xl border p-3 text-left', testMode === 'latest' ? 'border-accent/70 bg-accent/10' : 'border-line hover:bg-white/5']\"><span class=\"block text-sm font-extrabold\">{{ t('test.latest') }}</span><span class=\"mt-1 block text-xs leading-relaxed text-zinc-400\">{{ t('test.latestDesc') }}</span></button>" +
            "<button type=\"button\" @click=\"setTestMode('sample')\" :class=\"['test-mode-card rounded-xl border p-3 text-left', testMode === 'sample' ? 'border-accent/70 bg-accent/10' : 'border-line hover:bg-white/5']\"><span class=\"block text-sm font-extrabold\">{{ t('test.sample') }}</span><span class=\"mt-1 block text-xs leading-relaxed text-zinc-400\">{{ t('test.sampleDesc') }}</span></button>" +
            "<button type=\"button\" @click=\"setTestMode('custom')\" :class=\"['test-mode-card rounded-xl border p-3 text-left', testMode === 'custom' ? 'border-accent/70 bg-accent/10' : 'border-line hover:bg-white/5']\"><span class=\"block text-sm font-extrabold\">{{ t('test.custom') }}</span><span class=\"mt-1 block text-xs leading-relaxed text-zinc-400\">{{ t('test.customDesc') }}</span></button>" +
            "</div>" +
            "<div v-if=\"testMode === 'custom'\">" +
            '<div class="mb-1.5 flex flex-wrap items-center gap-2"><label class="text-[13px] font-semibold">{{ t(\'test.payloadLabel\') }}</label><span class="flex-1"></span><button type="button" @click="loadSampleIntoCustom" :disabled="!testReady() || !!testBusy" class="rounded-lg border border-line px-2.5 py-1 text-xs font-bold hover:bg-white/5 disabled:opacity-40">{{ t(\'test.loadSample\') }}</button><button type="button" @click="formatCustom" :disabled="!!testCustomError" class="rounded-lg border border-line px-2.5 py-1 text-xs font-bold hover:bg-white/5 disabled:opacity-40">{{ t(\'test.format\') }}</button></div>' +
            '<textarea v-model="testCustom" @input="onCustomInput" rows="9" spellcheck="false" class="test-json-input w-full rounded-xl border border-line bg-ink/70 px-3 py-2.5 font-mono text-xs leading-relaxed outline-none focus:border-accent/60" placeholder="{ \"output\": { \"email\": \"you@example.com\" } }"></textarea>' +
            '<p v-if="testCustomError" class="mt-1.5 text-xs text-red-300">{{ testCustomError }}</p>' +
            "</div>" +
            '<div v-if="testError" class="rounded-xl border border-red-500/40 bg-red-500/10 px-4 py-3 text-sm text-red-100"><p>{{ testError }}</p><p v-if="testErrorCode" class="mt-1 font-mono text-xs text-red-300">{{ testErrorCode }}</p><button v-if="testSuggestedMode" type="button" @click="setTestMode(testSuggestedMode); previewTest()" class="mt-2 rounded-lg bg-white px-3 py-1.5 text-xs font-extrabold text-zinc-900 hover:bg-zinc-200">{{ t(\'test.useMode\', { mode: testSuggestedMode }) }}</button></div>' +
            '<div v-if="testResult && testResult.execution" class="rounded-xl border border-emerald-500/40 bg-emerald-500/10 px-4 py-3">' +
            '<div class="flex flex-wrap items-center gap-2"><strong class="text-sm text-emerald-100">{{ t(\'test.executionN\', { id: testResult.execution.id }) }}</strong><span :class="[\'rounded-full border px-2 py-0.5 text-[11px] font-bold\', statusClass(testResult.execution.status)]">{{ statusLabel(testResult.execution.status) }}</span><span class="rounded-full border border-cyan-500/40 bg-cyan-500/10 px-2 py-0.5 text-[11px] font-bold text-cyan-300">{{ t(\'status.test\') }}</span><span class="flex-1"></span><a :href="\'#/executions/\' + testResult.execution.id" class="rounded-lg bg-white px-3 py-1.5 text-xs font-extrabold text-zinc-900 hover:bg-zinc-200">{{ t(\'test.openExecution\') }}</a></div>' +
            '<p v-if="testResult.execution.error_message" class="mt-2 text-sm text-red-200">{{ testResult.execution.error_message }}</p>' +
            "<p class=\"mt-1 text-xs text-emerald-200/80\">{{ t('test.recordedNote') }}</p>" +
            "</div>" +
            '<div v-if="testPreview" class="space-y-3">' +
            '<div class="rounded-xl border border-line bg-ink/40 p-4">' +
            '<div class="flex flex-wrap items-center gap-2"><h3 class="text-sm font-extrabold">{{ t(\'test.payloadTitle\') }}</h3><span class="rounded-full bg-white/10 px-2 py-0.5 text-[11px] font-bold text-zinc-300">{{ testPreview.mode }}</span><span class="flex-1"></span><button type="button" @click="copyJson(testPreview.payload, t(\'test.payload\'))" class="rounded-lg border border-line px-2.5 py-1 text-xs font-bold hover:bg-white/5">{{ t(\'test.copyJson\') }}</button></div>' +
            '<p v-if="testPreview.payload_source" class="mt-1 text-xs text-zinc-500">{{ testPreview.payload_source }}</p>' +
            '<pre class="test-json mt-3">{{ prettyJson(testPreview.payload) }}</pre>' +
            "</div>" +
            '<div v-if="(testPreview.warnings || []).length" class="rounded-xl border border-amber-500/40 bg-amber-500/10 px-4 py-3"><p class="text-sm font-bold text-amber-100">{{ t(\'test.warningsTitle\', { n: testPreview.warnings.length }) }}</p><ul class="mt-2 space-y-2"><li v-for="(w, i) in testPreview.warnings" :key="i" class="text-xs leading-relaxed text-amber-100"><span class="font-bold">{{ t(\'common.step\') }} {{ w.step_position }}</span><span v-if="w.field"> · <span class="font-mono">{{ w.field }}</span></span> · {{ warningLabel(w.code) }}<br>{{ w.message }}</li></ul></div>' +
            "<div v-else class=\"rounded-xl border border-emerald-500/40 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-100\">{{ t('test.noWarnings') }}</div>" +
            '<div class="space-y-2">' +
            '<article v-for="s in (testPreview.steps || [])" :key="s.position" class="rounded-xl border border-line bg-ink/40 p-4">' +
            '<div class="flex flex-wrap items-center gap-2"><span class="rounded-full bg-accent/15 px-2.5 py-1 text-xs font-bold text-accent2">{{ t(\'common.step\') }} {{ s.position }}</span><strong class="text-sm">{{ nodeLabel(catalog, s.integration_key, s.action_key, \'action\') }}</strong><span class="text-xs text-zinc-500">{{ igName(catalog, s.integration_key) }}</span><span class="flex-1"></span><button v-if="s.resolved_config" type="button" @click="copyJson(s.resolved_config, t(\'test.stepValues\', { n: s.position }))" class="rounded-lg border border-line px-2.5 py-1 text-xs font-bold hover:bg-white/5">{{ t(\'test.copyValues\') }}</button></div>' +
            '<pre v-if="s.resolved_config" class="test-json mt-3">{{ prettyJson(s.resolved_config) }}</pre>' +
            "<p v-else class=\"mt-2 text-sm text-amber-200\">{{ t('test.unresolved') }}</p>" +
            '<ul v-if="(s.warnings || []).length" class="mt-2 space-y-1.5"><li v-for="(w, i) in s.warnings" :key="i" class="text-xs leading-relaxed text-amber-200"><span class="font-bold">{{ warningLabel(w.code) }}</span><span v-if="w.field"> · <span class="font-mono">{{ w.field }}</span></span> — {{ w.message }}</li></ul>' +
            "</article>" +
            "</div>" +
            "</div>" +
            "<p v-else class=\"rounded-xl border border-line bg-ink/40 px-4 py-3 text-sm text-zinc-400\">{{ t('test.previewHint') }}</p>" +
            "</div>" +
            '<div class="flex flex-wrap items-center gap-2 border-t border-line p-5">' +
            '<button type="button" @click="closeTest" :disabled="!!testBusy" class="rounded-xl border border-line px-4 py-2.5 text-sm font-semibold hover:bg-white/5 disabled:opacity-40">{{ t(\'common.close\') }}</button>' +
            '<span class="flex-1"></span>' +
            '<button type="button" @click="previewTest" :disabled="!testReady() || !!testBusy || !!testCustomError" class="rounded-xl border border-line px-4 py-2.5 text-sm font-bold hover:bg-white/5 disabled:opacity-40"><span v-if="testBusy === \'preview\'"><span class="spin"></span> {{ t(\'test.previewing\') }}</span><span v-else>{{ t(\'test.preview\') }}</span></button>' +
            '<button type="button" @click="runTest" :disabled="!testReady() || !!testBusy || !!testCustomError" class="rounded-xl bg-accent px-5 py-2.5 text-sm font-extrabold text-white hover:bg-accent/85 disabled:opacity-40"><span v-if="testBusy === \'run\'"><span class="spin"></span> {{ t(\'test.running\') }}</span><span v-else>{{ t(\'test.run\') }}</span></button>' +
            "</div>" +
            "</div>" +
            "</div>" +
            "</template>" +
            "</div>",
    };
})();
