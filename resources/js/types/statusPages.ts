/** One row of the status pages list. */
export type StatusPageRow = {
    id: number;
    name: string;
    published: boolean;
    publicUrl: string;
    checks: number;
};

/** A check on a page, under the name visitors see. */
export type StatusPageCheck = {
    id: number;
    name: string;
};

/** A check that can be put on a page. */
export type StatusPageAvailableCheck = {
    id: number;
    name: string;
    host: string;
    project: string;
};

/** The editor's `page` prop; null while creating. */
export type StatusPageEditing = {
    id: number;
    name: string;
    slug: string;
    homepageUrl: string;
    published: boolean;
    showResponseTimes: boolean;
    publicUrl: string;
    checks: StatusPageCheck[];
};

export type StatusPageUpdate = {
    id: number;
    author: string | null;
    body: string;
    at: string;
};

/** Checks that went down together, as visitors see them. */
export type StatusPageOutage = {
    /** The first incident's id: what an update is written on. */
    id: number;
    title: string;
    startedAt: string;
    endedAt: string | null;
    duration: string;
    updates: StatusPageUpdate[];
};

/** What the editor sends (`SaveStatusPageRequest`). */
export type StatusPageForm = {
    name: string;
    slug: string;
    homepage_url: string;
    published: boolean;
    show_response_times: boolean;
    checks: StatusPageCheck[];
};

/** Why a custom domain is not working (`StatusPageDomainProblem`). */
export type StatusPageDomainProblem =
    | 'lookup_failed'
    | 'not_pointing'
    | 'not_owned'
    | 'taken'
    | 'no_certificate'
    | 'switched_off';

/** A page's custom domain and how far its setup is. */
export type StatusPageDomain = {
    host: string;
    recordName: string;
    recordValue: string;
    problem: StatusPageDomainProblem | null;
    verifiedAt: string | null;
    liveAt: string | null;
    /** Since when the DNS records of a verified domain are missing. */
    failingSince: string | null;
    checkedAt: string | null;
    /** Null when Bilis stopped checking on its own. */
    nextCheckAt: string | null;
};

/** The editor's `domain` prop; null when this instance offers no domains. */
export type StatusPageDomainSettings = {
    /** What a customer's CNAME points at. */
    target: string;
    current: StatusPageDomain | null;
};
