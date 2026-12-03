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
