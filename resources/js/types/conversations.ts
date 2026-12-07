export type ConversationParticipant = {
    id: number;
    name: string;
    profile_visible: boolean;
};

export type ConversationMessage = {
    id: number;
    body: string;
    mine: boolean;
    sent_at: string;
};

export type ReviewableClassGroup = {
    id: number;
    code: string;
    number: string;
    name: string;
};
