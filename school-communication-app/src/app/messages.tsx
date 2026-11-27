import { router } from "expo-router";
import { useEffect, useState } from "react";
import {
    ActivityIndicator,
    Alert,
    FlatList,
    Modal,
    Pressable,
    RefreshControl,
    SafeAreaView,
    ScrollView,
    StyleSheet,
    Text,
    TextInput,
    TouchableOpacity,
    View,
} from "react-native";

const API_URL =
  "http://10.32.133.166/school%20communication/mobile_messages.php";

type Message = {
  message_id: number;
  campaign_id: number | null;
  contact_id: number | null;
  channel: string;
  recipient_address: string;
  subject: string | null;
  body: string;
  queued_at: string | null;
  sent_at: string | null;
  status: string;
  cost: number | null;
  created_at: string;
};

export default function MessagesScreen() {
  const [messages, setMessages] = useState<Message[]>([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  const [search, setSearch] = useState("");
  const [statusFilter, setStatusFilter] = useState("All");
  const [channelFilter, setChannelFilter] = useState("All");

  const [modalVisible, setModalVisible] = useState(false);

  const [recipient, setRecipient] = useState("");
  const [channel, setChannel] = useState("SMS");
  const [subject, setSubject] = useState("");
  const [body, setBody] = useState("");

  const loadMessages = async () => {
    try {
      setLoading(true);

      const response = await fetch(API_URL, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({
          action: "list",
        }),
      });

      const data = await response.json();

      if (data.success) {
        setMessages(data.messages || []);
      } else {
        Alert.alert("Error", data.message || "Failed to load messages.");
      }
    } catch (error) {
      console.log(error);
      Alert.alert(
        "Connection Error",
        "Could not connect to the school communication server.",
      );
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  };

  useEffect(() => {
    loadMessages();
  }, []);

  const refreshMessages = () => {
    setRefreshing(true);
    loadMessages();
  };

  const addMessage = async () => {
    if (!recipient.trim()) {
      Alert.alert("Required", "Please enter the recipient.");
      return;
    }

    if (!body.trim()) {
      Alert.alert("Required", "Please enter the message.");
      return;
    }

    try {
      const response = await fetch(API_URL, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({
          action: "add",
          recipient_address: recipient.trim(),
          channel,
          subject: subject.trim(),
          body: body.trim(),
        }),
      });

      const data = await response.json();

      if (data.success) {
        Alert.alert("Success", "Message added successfully.");
        setRecipient("");
        setSubject("");
        setBody("");
        setChannel("SMS");
        setModalVisible(false);
        loadMessages();
      } else {
        Alert.alert("Error", data.message || "Failed to add message.");
      }
    } catch (error) {
      console.log(error);
      Alert.alert("Connection Error", "Could not connect to the server.");
    }
  };

  const deleteMessage = (messageId: number) => {
    Alert.alert(
      "Delete Message",
      "Are you sure you want to delete this message?",
      [
        {
          text: "Cancel",
          style: "cancel",
        },
        {
          text: "Delete",
          style: "destructive",
          onPress: async () => {
            try {
              const response = await fetch(API_URL, {
                method: "POST",
                headers: {
                  "Content-Type": "application/json",
                },
                body: JSON.stringify({
                  action: "delete",
                  message_id: messageId,
                }),
              });

              const data = await response.json();

              if (data.success) {
                Alert.alert("Success", "Message deleted.");
                loadMessages();
              } else {
                Alert.alert(
                  "Error",
                  data.message || "Failed to delete message.",
                );
              }
            } catch (error) {
              console.log(error);
              Alert.alert("Error", "Could not connect to the server.");
            }
          },
        },
      ],
    );
  };

  const filteredMessages = messages.filter((message) => {
    const searchText = search.toLowerCase();

    const matchesSearch =
      message.recipient_address?.toLowerCase().includes(searchText) ||
      message.body?.toLowerCase().includes(searchText) ||
      message.subject?.toLowerCase().includes(searchText);

    const matchesStatus =
      statusFilter === "All" ||
      message.status?.toLowerCase() === statusFilter.toLowerCase();

    const matchesChannel =
      channelFilter === "All" ||
      message.channel?.toLowerCase() === channelFilter.toLowerCase();

    return matchesSearch && matchesStatus && matchesChannel;
  });

  const getStatusColor = (status: string) => {
    switch (status?.toLowerCase()) {
      case "delivered":
        return "#2e7d32";
      case "sent":
        return "#1565c0";
      case "queued":
        return "#ef6c00";
      case "failed":
        return "#c62828";
      default:
        return "#607d8b";
    }
  };

  const renderMessage = ({ item }: { item: Message }) => (
    <View style={styles.messageCard}>
      <View style={styles.cardTop}>
        <View style={styles.channelBadge}>
          <Text style={styles.channelText}>
            {item.channel === "SMS" ? "📱 SMS" : "✉️ Email"}
          </Text>
        </View>

        <View
          style={[
            styles.statusBadge,
            { backgroundColor: getStatusColor(item.status) },
          ]}
        >
          <Text style={styles.statusText}>{item.status}</Text>
        </View>
      </View>

      <Text style={styles.recipientLabel}>Recipient</Text>
      <Text style={styles.recipient}>{item.recipient_address}</Text>

      {item.subject ? (
        <>
          <Text style={styles.subjectLabel}>Subject</Text>
          <Text style={styles.subject}>{item.subject}</Text>
        </>
      ) : null}

      <Text style={styles.body}>{item.body}</Text>

      <View style={styles.cardBottom}>
        <Text style={styles.date}>
          {item.created_at ? item.created_at.substring(0, 16) : "No date"}
        </Text>

        <TouchableOpacity
          style={styles.deleteButton}
          onPress={() => deleteMessage(item.message_id)}
        >
          <Text style={styles.deleteText}>Delete</Text>
        </TouchableOpacity>
      </View>
    </View>
  );

  return (
    <SafeAreaView style={styles.container}>
      {/* HEADER */}
      <View style={styles.header}>
        <TouchableOpacity
          style={styles.backButton}
          onPress={() => router.back()}
        >
          <Text style={styles.backText}>‹</Text>
        </TouchableOpacity>

        <View style={styles.headerTextContainer}>
          <Text style={styles.headerTitle}>Messages</Text>
          <Text style={styles.headerSubtitle}>
            School communication messages
          </Text>
        </View>

        <TouchableOpacity
          style={styles.addHeaderButton}
          onPress={() => setModalVisible(true)}
        >
          <Text style={styles.addHeaderText}>+</Text>
        </TouchableOpacity>
      </View>

      {/* SUMMARY */}
      <View style={styles.summaryContainer}>
        <View style={styles.summaryCard}>
          <Text style={styles.summaryNumber}>{messages.length}</Text>
          <Text style={styles.summaryLabel}>Total</Text>
        </View>

        <View style={styles.summaryCard}>
          <Text style={styles.summaryNumber}>
            {messages.filter((m) => m.status === "Delivered").length}
          </Text>
          <Text style={styles.summaryLabel}>Delivered</Text>
        </View>

        <View style={styles.summaryCard}>
          <Text style={styles.summaryNumber}>
            {messages.filter((m) => m.status === "Queued").length}
          </Text>
          <Text style={styles.summaryLabel}>Queued</Text>
        </View>
      </View>

      {/* SEARCH */}
      <View style={styles.searchContainer}>
        <Text style={styles.searchIcon}>🔍</Text>

        <TextInput
          style={styles.searchInput}
          placeholder="Search messages..."
          placeholderTextColor="#7b8794"
          value={search}
          onChangeText={setSearch}
        />
      </View>

      {/* FILTERS */}
      <ScrollView
        horizontal
        showsHorizontalScrollIndicator={false}
        style={styles.filterScroll}
        contentContainerStyle={styles.filterContent}
      >
        {["All", "Queued", "Sent", "Delivered", "Failed"].map((status) => (
          <TouchableOpacity
            key={status}
            style={[
              styles.filterButton,
              statusFilter === status && styles.filterButtonActive,
            ]}
            onPress={() => setStatusFilter(status)}
          >
            <Text
              style={[
                styles.filterText,
                statusFilter === status && styles.filterTextActive,
              ]}
            >
              {status}
            </Text>
          </TouchableOpacity>
        ))}

        {["All", "SMS", "Email"].map((item) => (
          <TouchableOpacity
            key={item}
            style={[
              styles.filterButton,
              channelFilter === item && styles.filterButtonActive,
            ]}
            onPress={() => setChannelFilter(item)}
          >
            <Text
              style={[
                styles.filterText,
                channelFilter === item && styles.filterTextActive,
              ]}
            >
              {item}
            </Text>
          </TouchableOpacity>
        ))}
      </ScrollView>

      {/* LIST */}
      {loading ? (
        <View style={styles.loadingContainer}>
          <ActivityIndicator size="large" color="#d4a72c" />
          <Text style={styles.loadingText}>Loading messages...</Text>
        </View>
      ) : (
        <FlatList
          data={filteredMessages}
          keyExtractor={(item) => String(item.message_id)}
          renderItem={renderMessage}
          contentContainerStyle={styles.listContent}
          refreshControl={
            <RefreshControl
              refreshing={refreshing}
              onRefresh={refreshMessages}
              tintColor="#d4a72c"
            />
          }
          ListEmptyComponent={
            <View style={styles.emptyContainer}>
              <Text style={styles.emptyIcon}>💬</Text>
              <Text style={styles.emptyTitle}>No Messages Found</Text>
              <Text style={styles.emptyText}>
                There are no messages matching your search or filters.
              </Text>
            </View>
          }
        />
      )}

      {/* ADD MESSAGE MODAL */}
      <Modal
        visible={modalVisible}
        animationType="slide"
        transparent
        onRequestClose={() => setModalVisible(false)}
      >
        <View style={styles.modalOverlay}>
          <View style={styles.modalContainer}>
            <View style={styles.modalHeader}>
              <View>
                <Text style={styles.modalTitle}>New Message</Text>
                <Text style={styles.modalSubtitle}>
                  Create a school communication message
                </Text>
              </View>

              <TouchableOpacity
                onPress={() => setModalVisible(false)}
                style={styles.closeButton}
              >
                <Text style={styles.closeText}>×</Text>
              </TouchableOpacity>
            </View>

            <ScrollView showsVerticalScrollIndicator={false}>
              <Text style={styles.inputLabel}>Recipient</Text>
              <TextInput
                style={styles.input}
                placeholder="Phone number or email"
                placeholderTextColor="#8a94a6"
                value={recipient}
                onChangeText={setRecipient}
              />

              <Text style={styles.inputLabel}>Channel</Text>

              <View style={styles.channelRow}>
                <Pressable
                  style={[
                    styles.channelOption,
                    channel === "SMS" && styles.channelOptionActive,
                  ]}
                  onPress={() => setChannel("SMS")}
                >
                  <Text
                    style={[
                      styles.channelOptionText,
                      channel === "SMS" && styles.channelOptionTextActive,
                    ]}
                  >
                    📱 SMS
                  </Text>
                </Pressable>

                <Pressable
                  style={[
                    styles.channelOption,
                    channel === "Email" && styles.channelOptionActive,
                  ]}
                  onPress={() => setChannel("Email")}
                >
                  <Text
                    style={[
                      styles.channelOptionText,
                      channel === "Email" && styles.channelOptionTextActive,
                    ]}
                  >
                    ✉️ Email
                  </Text>
                </Pressable>
              </View>

              <Text style={styles.inputLabel}>Subject</Text>
              <TextInput
                style={styles.input}
                placeholder="Message subject (optional)"
                placeholderTextColor="#8a94a6"
                value={subject}
                onChangeText={setSubject}
              />

              <Text style={styles.inputLabel}>Message</Text>
              <TextInput
                style={[styles.input, styles.messageInput]}
                placeholder="Type your message..."
                placeholderTextColor="#8a94a6"
                value={body}
                onChangeText={setBody}
                multiline
                textAlignVertical="top"
              />

              <TouchableOpacity style={styles.saveButton} onPress={addMessage}>
                <Text style={styles.saveButtonText}>Save Message</Text>
              </TouchableOpacity>

              <TouchableOpacity
                style={styles.cancelButton}
                onPress={() => setModalVisible(false)}
              >
                <Text style={styles.cancelButtonText}>Cancel</Text>
              </TouchableOpacity>
            </ScrollView>
          </View>
        </View>
      </Modal>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: "#f4f0e6",
  },

  header: {
    backgroundColor: "#071d35",
    paddingHorizontal: 18,
    paddingTop: 18,
    paddingBottom: 20,
    flexDirection: "row",
    alignItems: "center",
  },

  backButton: {
    width: 42,
    height: 42,
    borderRadius: 21,
    backgroundColor: "rgba(255,255,255,0.12)",
    alignItems: "center",
    justifyContent: "center",
    marginRight: 12,
  },

  backText: {
    color: "#ffffff",
    fontSize: 34,
    lineHeight: 36,
    marginTop: -4,
  },

  headerTextContainer: {
    flex: 1,
  },

  headerTitle: {
    color: "#ffffff",
    fontSize: 23,
    fontWeight: "800",
  },

  headerSubtitle: {
    color: "#d9e2ec",
    fontSize: 12,
    marginTop: 3,
  },

  addHeaderButton: {
    width: 42,
    height: 42,
    borderRadius: 21,
    backgroundColor: "#d4a72c",
    alignItems: "center",
    justifyContent: "center",
  },

  addHeaderText: {
    color: "#071d35",
    fontSize: 29,
    fontWeight: "700",
    marginTop: -2,
  },

  summaryContainer: {
    flexDirection: "row",
    paddingHorizontal: 14,
    paddingTop: 14,
    gap: 10,
  },

  summaryCard: {
    flex: 1,
    backgroundColor: "#ffffff",
    borderRadius: 15,
    paddingVertical: 13,
    alignItems: "center",
    borderWidth: 1,
    borderColor: "#e7c85c",
  },

  summaryNumber: {
    fontSize: 20,
    fontWeight: "800",
    color: "#071d35",
  },

  summaryLabel: {
    fontSize: 11,
    color: "#627d98",
    marginTop: 3,
  },

  searchContainer: {
    marginHorizontal: 14,
    marginTop: 14,
    backgroundColor: "#ffffff",
    borderRadius: 13,
    height: 48,
    flexDirection: "row",
    alignItems: "center",
    paddingHorizontal: 14,
    borderWidth: 1,
    borderColor: "#d9e2ec",
  },

  searchIcon: {
    fontSize: 18,
    marginRight: 8,
  },

  searchInput: {
    flex: 1,
    color: "#102a43",
    fontSize: 14,
  },

  filterScroll: {
    maxHeight: 50,
    marginTop: 10,
  },

  filterContent: {
    paddingHorizontal: 14,
    gap: 8,
  },

  filterButton: {
    paddingHorizontal: 14,
    paddingVertical: 8,
    borderRadius: 18,
    backgroundColor: "#ffffff",
    borderWidth: 1,
    borderColor: "#d9e2ec",
  },

  filterButtonActive: {
    backgroundColor: "#d4a72c",
    borderColor: "#d4a72c",
  },

  filterText: {
    color: "#486581",
    fontSize: 12,
    fontWeight: "600",
  },

  filterTextActive: {
    color: "#071d35",
    fontWeight: "800",
  },

  listContent: {
    padding: 14,
    paddingBottom: 30,
  },

  messageCard: {
    backgroundColor: "#ffffff",
    borderRadius: 17,
    padding: 16,
    marginBottom: 12,
    borderLeftWidth: 4,
    borderLeftColor: "#d4a72c",
    elevation: 2,
  },

  cardTop: {
    flexDirection: "row",
    justifyContent: "space-between",
    alignItems: "center",
    marginBottom: 12,
  },

  channelBadge: {
    backgroundColor: "#eef2f6",
    borderRadius: 12,
    paddingHorizontal: 10,
    paddingVertical: 5,
  },

  channelText: {
    color: "#102a43",
    fontSize: 11,
    fontWeight: "700",
  },

  statusBadge: {
    borderRadius: 12,
    paddingHorizontal: 10,
    paddingVertical: 5,
  },

  statusText: {
    color: "#ffffff",
    fontSize: 10,
    fontWeight: "800",
  },

  recipientLabel: {
    color: "#829ab1",
    fontSize: 10,
    fontWeight: "700",
    textTransform: "uppercase",
  },

  recipient: {
    color: "#102a43",
    fontSize: 15,
    fontWeight: "800",
    marginTop: 2,
  },

  subjectLabel: {
    color: "#829ab1",
    fontSize: 10,
    fontWeight: "700",
    textTransform: "uppercase",
    marginTop: 10,
  },

  subject: {
    color: "#243b53",
    fontSize: 14,
    fontWeight: "700",
    marginTop: 2,
  },

  body: {
    color: "#486581",
    fontSize: 13,
    lineHeight: 20,
    marginTop: 10,
  },

  cardBottom: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    marginTop: 14,
    paddingTop: 10,
    borderTopWidth: 1,
    borderTopColor: "#edf2f7",
  },

  date: {
    color: "#829ab1",
    fontSize: 10,
  },

  deleteButton: {
    backgroundColor: "#fff1f0",
    paddingHorizontal: 11,
    paddingVertical: 6,
    borderRadius: 9,
  },

  deleteText: {
    color: "#c62828",
    fontSize: 11,
    fontWeight: "700",
  },

  loadingContainer: {
    flex: 1,
    alignItems: "center",
    justifyContent: "center",
  },

  loadingText: {
    color: "#486581",
    marginTop: 10,
    fontSize: 13,
  },

  emptyContainer: {
    alignItems: "center",
    justifyContent: "center",
    paddingTop: 70,
    paddingHorizontal: 30,
  },

  emptyIcon: {
    fontSize: 45,
  },

  emptyTitle: {
    color: "#102a43",
    fontSize: 19,
    fontWeight: "800",
    marginTop: 12,
  },

  emptyText: {
    color: "#627d98",
    textAlign: "center",
    marginTop: 6,
    lineHeight: 19,
  },

  modalOverlay: {
    flex: 1,
    backgroundColor: "rgba(7,29,53,0.65)",
    justifyContent: "flex-end",
  },

  modalContainer: {
    backgroundColor: "#f4f0e6",
    borderTopLeftRadius: 25,
    borderTopRightRadius: 25,
    maxHeight: "90%",
    padding: 20,
  },

  modalHeader: {
    flexDirection: "row",
    justifyContent: "space-between",
    alignItems: "center",
    marginBottom: 20,
  },

  modalTitle: {
    color: "#071d35",
    fontSize: 22,
    fontWeight: "800",
  },

  modalSubtitle: {
    color: "#627d98",
    fontSize: 12,
    marginTop: 3,
  },

  closeButton: {
    width: 38,
    height: 38,
    borderRadius: 19,
    backgroundColor: "#ffffff",
    alignItems: "center",
    justifyContent: "center",
  },

  closeText: {
    color: "#071d35",
    fontSize: 27,
    marginTop: -3,
  },

  inputLabel: {
    color: "#102a43",
    fontSize: 12,
    fontWeight: "800",
    marginBottom: 7,
    marginTop: 10,
  },

  input: {
    backgroundColor: "#ffffff",
    borderRadius: 12,
    borderWidth: 1,
    borderColor: "#d9e2ec",
    paddingHorizontal: 13,
    paddingVertical: 12,
    color: "#102a43",
    fontSize: 14,
  },

  messageInput: {
    minHeight: 110,
  },

  channelRow: {
    flexDirection: "row",
    gap: 10,
  },

  channelOption: {
    flex: 1,
    backgroundColor: "#ffffff",
    borderWidth: 1,
    borderColor: "#d9e2ec",
    borderRadius: 12,
    paddingVertical: 12,
    alignItems: "center",
  },

  channelOptionActive: {
    backgroundColor: "#d4a72c",
    borderColor: "#d4a72c",
  },

  channelOptionText: {
    color: "#486581",
    fontWeight: "700",
    fontSize: 13,
  },

  channelOptionTextActive: {
    color: "#071d35",
  },

  saveButton: {
    backgroundColor: "#071d35",
    borderRadius: 13,
    paddingVertical: 14,
    alignItems: "center",
    marginTop: 20,
  },

  saveButtonText: {
    color: "#ffffff",
    fontSize: 14,
    fontWeight: "800",
  },

  cancelButton: {
    backgroundColor: "#ffffff",
    borderRadius: 13,
    paddingVertical: 13,
    alignItems: "center",
    marginTop: 10,
    marginBottom: 15,
    borderWidth: 1,
    borderColor: "#d9e2ec",
  },

  cancelButtonText: {
    color: "#486581",
    fontSize: 14,
    fontWeight: "700",
  },
});
