export type ConversationParticipant = {
    id: number;
    name: string;
    profile_visible: boolean;
};

export type ConversationMessage = {
    id: number;
    body: string | null;
    mine: boolean;
    sent_at: string;
    edited_at: string | null;
    deleted: boolean;
};

export type ReviewableClassGroup = {
    id: number;
    code: string;
    number: string;
    name: string;
};

export type ConversationSummary = {
    id: number;
    participant: string;
    preview: string | null;
    unread: number;
    last_message_mine: boolean;
    last_message_at: string | null;
};
