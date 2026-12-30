const { modules, registerPage, adminUrl } = window.Sunrice;
export const admin = {
    React: modules.react,
    inertia: modules["@inertiajs/react"],
    ui: modules["@imajiner/admin-sdk/ui"],
    registerPage,
    adminUrl,
};
