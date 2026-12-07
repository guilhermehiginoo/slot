export type PersonRole = 'professor' | 'monitor';

export type PersonSearchResult = {
    id: number;
    name: string;
    role: PersonRole;
    courses: string[];
};

export type PeopleFilters = {
    search: string | null;
    role: PersonRole | null;
};

export type PersonProfile = {
    id: number;
    name: string;
    role: PersonRole;
};

export type PersonClassGroup = {
    id: number;
    number: string;
    course: {
        code: string;
        name: string;
    };
};
