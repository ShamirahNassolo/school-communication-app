import { useRouter } from "expo-router";
import { useEffect, useState } from "react";
import {
    ActivityIndicator,
    Alert,
    FlatList,
    KeyboardAvoidingView,
    Modal,
    Platform,
    Pressable,
    RefreshControl,
    ScrollView,
    StyleSheet,
    Text,
    TextInput,
    View,
} from "react-native";

const API_URL =
  "http://10.32.133.166/school%20communication/mobile_announcements.php";

type Announcement = {
  announcement_id: number;
  title: string;
  body: string;
  audience: string;
  term_id: number | null;
  publish_date: string;
  expiry_date: string;
  priority: string;
  academic_year: string | null;
  term_name: string | null;
};

type Term = {
  term_id: number;
  academic_year: string;
  term_name: string;
  start_date: string;
  end_date: string;
  is_current: number;
};

const AUDIENCES = ["All", "Parents", "Students", "Staff"];

const PRIORITIES = ["Normal", "High", "Urgent"];

export default function AnnouncementsScreen() {
  const router = useRouter();

  const [announcements, setAnnouncements] = useState<Announcement[]>([]);

  const [terms, setTerms] = useState<Term[]>([]);

  const [counts, setCounts] = useState({
    total: 0,
    parents: 0,
    students: 0,
    staff: 0,
    all: 0,
    high_priority: 0,
  });

  const [search, setSearch] = useState("");
  const [selectedAudience, setSelectedAudience] = useState("All");

  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  const [modalVisible, setModalVisible] = useState(false);
  const [editingAnnouncement, setEditingAnnouncement] =
    useState<Announcement | null>(null);

  const [saving, setSaving] = useState(false);

  const [title, setTitle] = useState("");
  const [body, setBody] = useState("");
  const [audience, setAudience] = useState("Parents");
  const [termId, setTermId] = useState<number | null>(null);
  const [publishDate, setPublishDate] = useState("");
  const [expiryDate, setExpiryDate] = useState("");
  const [priority, setPriority] = useState("Normal");

  const loadAnnouncements = async (
    showLoader = true,
    customSearch = search,
    customAudience = selectedAudience,
  ) => {
    try {
      if (showLoader) {
        setLoading(true);
      }

      const response = await fetch(API_URL, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({
          action: "list",
          search: customSearch,
          audience: customAudience === "All" ? "" : customAudience,
        }),
      });

      const text = await response.text();

      console.log("Announcements response:", text);

      const data = JSON.parse(text);

      if (data.success) {
        setAnnouncements(data.announcements || []);

        setTerms(data.terms || []);

        setCounts(
          data.counts || {
            total: 0,
            parents: 0,
            students: 0,
            staff: 0,
            all: 0,
            high_priority: 0,
          },
        );
      } else {
        Alert.alert("Error", data.message || "Unable to load announcements.");
      }
    } catch (error) {
      console.log("Announcements error:", error);

      Alert.alert(
        "Connection Error",
        "Unable to connect to the school server.",
      );
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  };

  useEffect(() => {
    loadAnnouncements();
  }, []);

  const handleSearch = () => {
    loadAnnouncements(true, search, selectedAudience);
  };

  const changeAudience = (value: string) => {
    setSelectedAudience(value);

    loadAnnouncements(true, search, value);
  };

  const openAddModal = () => {
    setEditingAnnouncement(null);

    setTitle("");
    setBody("");
    setAudience("Parents");
    setPriority("Normal");

    if (terms.length > 0) {
      const currentTerm = terms.find((term) => Number(term.is_current) === 1);

      setTermId(currentTerm ? currentTerm.term_id : terms[0].term_id);
    } else {
      setTermId(null);
    }

    const today = new Date().toISOString().split("T")[0];

    setPublishDate(today);
    setExpiryDate(today);

    setModalVisible(true);
  };

  const openEditModal = (item: Announcement) => {
    setEditingAnnouncement(item);

    setTitle(item.title);
    setBody(item.body);
    setAudience(item.audience);
    setPriority(item.priority);
    setTermId(item.term_id ? Number(item.term_id) : null);

    setPublishDate(item.publish_date ? item.publish_date.substring(0, 10) : "");

    setExpiryDate(item.expiry_date ? item.expiry_date.substring(0, 10) : "");

    setModalVisible(true);
  };

  const saveAnnouncement = async () => {
    if (!title.trim()) {
      Alert.alert("Required", "Please enter an announcement title.");
      return;
    }

    if (!body.trim()) {
      Alert.alert("Required", "Please enter the announcement message.");
      return;
    }

    if (!publishDate.trim()) {
      Alert.alert("Required", "Please enter the publish date.");
      return;
    }

    if (!expiryDate.trim()) {
      Alert.alert("Required", "Please enter the expiry date.");
      return;
    }

    setSaving(true);

    try {
      const requestBody = {
        action: editingAnnouncement ? "update" : "add",

        ...(editingAnnouncement
          ? {
              announcement_id: editingAnnouncement.announcement_id,
            }
          : {}),

        title: title.trim(),
        body: body.trim(),
        audience,
        term_id: termId,
        publish_date: publishDate.trim(),
        expiry_date: expiryDate.trim(),
        priority,
      };

      console.log("Saving announcement:", requestBody);

      const response = await fetch(API_URL, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify(requestBody),
      });

      const text = await response.text();

      console.log("Save announcement response:", text);

      const data = JSON.parse(text);

      if (data.success) {
        setModalVisible(false);

        Alert.alert(
          "Success",
          data.message || "Announcement saved successfully.",
        );

        loadAnnouncements(false);
      } else {
        Alert.alert(
          "Unable to Save",
          data.message || "The announcement could not be saved.",
        );
      }
    } catch (error) {
      console.log("Save announcement error:", error);

      Alert.alert(
        "Connection Error",
        "Could not connect to the school server.",
      );
    } finally {
      setSaving(false);
    }
  };

  const deleteAnnouncement = (item: Announcement) => {
    Alert.alert("Delete Announcement", `Delete "${item.title}"?`, [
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
                announcement_id: item.announcement_id,
              }),
            });

            const text = await response.text();

            console.log("Delete announcement response:", text);

            const data = JSON.parse(text);

            if (data.success) {
              Alert.alert("Deleted", data.message);

              loadAnnouncements(false);
            } else {
              Alert.alert(
                "Cannot Delete",
                data.message || "The announcement could not be deleted.",
              );
            }
          } catch (error) {
            Alert.alert(
              "Connection Error",
              "Could not connect to the school server.",
            );
          }
        },
      },
    ]);
  };

  const getPriorityStyle = (value: string) => {
    if (value === "Urgent") {
      return styles.urgentBadge;
    }

    if (value === "High") {
      return styles.highBadge;
    }

    return styles.normalBadge;
  };

  const renderAnnouncement = ({ item }: { item: Announcement }) => {
    return (
      <View style={styles.announcementCard}>
        <View style={styles.cardHeader}>
          <View style={styles.announcementIcon}>
            <Text style={styles.announcementIconText}>📢</Text>
          </View>

          <View style={styles.titleArea}>
            <Text style={styles.announcementTitle}>{item.title}</Text>

            <View style={styles.badgeRow}>
              <View style={styles.audienceBadge}>
                <Text style={styles.badgeText}>{item.audience}</Text>
              </View>

              <View
                style={[styles.priorityBadge, getPriorityStyle(item.priority)]}
              >
                <Text style={styles.badgeText}>{item.priority}</Text>
              </View>
            </View>
          </View>
        </View>

        <Text style={styles.announcementBody} numberOfLines={4}>
          {item.body}
        </Text>

        <View style={styles.infoBox}>
          <View style={styles.infoRow}>
            <Text style={styles.infoLabel}>📅 Publish</Text>

            <Text style={styles.infoValue}>
              {item.publish_date
                ? item.publish_date.substring(0, 10)
                : "Not set"}
            </Text>
          </View>

          <View style={styles.infoRow}>
            <Text style={styles.infoLabel}>⏳ Expires</Text>

            <Text style={styles.infoValue}>
              {item.expiry_date ? item.expiry_date.substring(0, 10) : "Not set"}
            </Text>
          </View>

          <View style={styles.infoRow}>
            <Text style={styles.infoLabel}>📚 Term</Text>

            <Text style={styles.infoValue}>
              {item.term_name
                ? `${item.academic_year} - ${item.term_name}`
                : "No term"}
            </Text>
          </View>
        </View>

        <View style={styles.cardActions}>
          <Pressable
            style={styles.editButton}
            onPress={() => openEditModal(item)}
          >
            <Text style={styles.editButtonText}>Edit</Text>
          </Pressable>

          <Pressable
            style={styles.deleteButton}
            onPress={() => deleteAnnouncement(item)}
          >
            <Text style={styles.deleteButtonText}>Delete</Text>
          </Pressable>
        </View>
      </View>
    );
  };

  return (
    <View style={styles.container}>
      <View style={styles.header}>
        <View>
          <Text style={styles.headerSmall}>PRECIOUS MOMENTS SCHOOLS</Text>

          <Text style={styles.headerTitle}>Announcements</Text>
        </View>

        <Pressable style={styles.backButton} onPress={() => router.back()}>
          <Text style={styles.backText}>←</Text>
        </Pressable>
      </View>

      <View style={styles.content}>
        <View style={styles.summaryRow}>
          <View style={styles.summaryCard}>
            <Text style={styles.summaryNumber}>{counts.total}</Text>

            <Text style={styles.summaryLabel}>Total</Text>
          </View>

          <View style={styles.summaryCard}>
            <Text style={styles.summaryNumber}>{counts.parents}</Text>

            <Text style={styles.summaryLabel}>Parents</Text>
          </View>

          <View style={styles.summaryCard}>
            <Text style={styles.summaryNumber}>{counts.students}</Text>

            <Text style={styles.summaryLabel}>Students</Text>
          </View>

          <View style={styles.summaryCard}>
            <Text style={styles.summaryNumber}>{counts.high_priority}</Text>

            <Text style={styles.summaryLabel}>High Priority</Text>
          </View>
        </View>

        <View style={styles.searchRow}>
          <TextInput
            style={styles.searchInput}
            placeholder="Search announcements..."
            placeholderTextColor="#8b8b8b"
            value={search}
            onChangeText={setSearch}
            onSubmitEditing={handleSearch}
          />

          <Pressable style={styles.searchButton} onPress={handleSearch}>
            <Text style={styles.searchButtonText}>🔍</Text>
          </Pressable>
        </View>

        <ScrollView
          horizontal
          showsHorizontalScrollIndicator={false}
          style={styles.filterScroll}
          contentContainerStyle={styles.filterContent}
        >
          {AUDIENCES.map((value) => (
            <Pressable
              key={value}
              style={[
                styles.filterButton,
                selectedAudience === value && styles.filterButtonActive,
              ]}
              onPress={() => changeAudience(value)}
            >
              <Text
                style={[
                  styles.filterText,
                  selectedAudience === value && styles.filterTextActive,
                ]}
              >
                {value}
              </Text>
            </Pressable>
          ))}
        </ScrollView>

        <View style={styles.listHeader}>
          <View>
            <Text style={styles.sectionTitle}>School Announcements</Text>

            <Text style={styles.sectionSubtitle}>
              Manage school communication notices
            </Text>
          </View>

          <Pressable style={styles.addButton} onPress={openAddModal}>
            <Text style={styles.addButtonText}>+ Add</Text>
          </Pressable>
        </View>

        {loading ? (
          <View style={styles.loader}>
            <ActivityIndicator size="large" color="#d4af37" />

            <Text style={styles.loaderText}>Loading announcements...</Text>
          </View>
        ) : (
          <FlatList
            data={announcements}
            keyExtractor={(item) => String(item.announcement_id)}
            renderItem={renderAnnouncement}
            showsVerticalScrollIndicator={false}
            contentContainerStyle={
              announcements.length === 0
                ? styles.emptyContainer
                : styles.listContent
            }
            refreshControl={
              <RefreshControl
                refreshing={refreshing}
                onRefresh={() => {
                  setRefreshing(true);
                  loadAnnouncements(false);
                }}
                tintColor="#d4af37"
              />
            }
            ListEmptyComponent={
              <View style={styles.emptyBox}>
                <Text style={styles.emptyIcon}>📢</Text>

                <Text style={styles.emptyTitle}>No Announcements Found</Text>

                <Text style={styles.emptyText}>
                  Try another search or audience filter, or add a new
                  announcement.
                </Text>
              </View>
            }
          />
        )}
      </View>

      <Modal
        visible={modalVisible}
        animationType="slide"
        transparent
        onRequestClose={() => setModalVisible(false)}
      >
        <KeyboardAvoidingView
          style={styles.modalOverlay}
          behavior={Platform.OS === "ios" ? "padding" : undefined}
        >
          <View style={styles.modalBox}>
            <View style={styles.modalHeader}>
              <View>
                <Text style={styles.modalTitle}>
                  {editingAnnouncement
                    ? "Edit Announcement"
                    : "New Announcement"}
                </Text>

                <Text style={styles.modalSubtitle}>
                  Create a school communication notice
                </Text>
              </View>

              <Pressable onPress={() => setModalVisible(false)}>
                <Text style={styles.closeButton}>✕</Text>
              </Pressable>
            </View>

            <ScrollView showsVerticalScrollIndicator={false}>
              <Text style={styles.inputLabel}>Title *</Text>

              <TextInput
                style={styles.input}
                placeholder="e.g. Parents Meeting"
                placeholderTextColor="#999"
                value={title}
                onChangeText={setTitle}
              />

              <Text style={styles.inputLabel}>Message *</Text>

              <TextInput
                style={[styles.input, styles.messageInput]}
                placeholder="Enter the announcement message..."
                placeholderTextColor="#999"
                multiline
                textAlignVertical="top"
                value={body}
                onChangeText={setBody}
              />

              <Text style={styles.inputLabel}>Audience *</Text>

              <View style={styles.optionWrap}>
                {AUDIENCES.filter((value) => value !== "All").map((value) => (
                  <Pressable
                    key={value}
                    style={[
                      styles.optionButton,
                      audience === value && styles.optionButtonActive,
                    ]}
                    onPress={() => setAudience(value)}
                  >
                    <Text
                      style={[
                        styles.optionText,
                        audience === value && styles.optionTextActive,
                      ]}
                    >
                      {value}
                    </Text>
                  </Pressable>
                ))}
              </View>

              <Text style={styles.inputLabel}>Priority</Text>

              <View style={styles.optionWrap}>
                {PRIORITIES.map((value) => (
                  <Pressable
                    key={value}
                    style={[
                      styles.optionButton,
                      priority === value && styles.optionButtonActive,
                    ]}
                    onPress={() => setPriority(value)}
                  >
                    <Text
                      style={[
                        styles.optionText,
                        priority === value && styles.optionTextActive,
                      ]}
                    >
                      {value}
                    </Text>
                  </Pressable>
                ))}
              </View>

              <Text style={styles.inputLabel}>Academic Term</Text>

              {terms.length === 0 ? (
                <Text style={styles.noTerms}>No academic terms found.</Text>
              ) : (
                <View style={styles.termWrap}>
                  {terms.map((term) => (
                    <Pressable
                      key={term.term_id}
                      style={[
                        styles.termButton,
                        termId === term.term_id && styles.termButtonActive,
                      ]}
                      onPress={() => setTermId(term.term_id)}
                    >
                      <Text
                        style={[
                          styles.termText,
                          termId === term.term_id && styles.termTextActive,
                        ]}
                      >
                        {term.academic_year} {term.term_name}
                      </Text>

                      {Number(term.is_current) === 1 && (
                        <Text style={styles.currentTerm}>Current</Text>
                      )}
                    </Pressable>
                  ))}
                </View>
              )}

              <Text style={styles.inputLabel}>Publish Date *</Text>

              <TextInput
                style={styles.input}
                placeholder="YYYY-MM-DD"
                placeholderTextColor="#999"
                value={publishDate}
                onChangeText={setPublishDate}
              />

              <Text style={styles.inputLabel}>Expiry Date *</Text>

              <TextInput
                style={styles.input}
                placeholder="YYYY-MM-DD"
                placeholderTextColor="#999"
                value={expiryDate}
                onChangeText={setExpiryDate}
              />

              <Pressable
                style={[styles.saveButton, saving && styles.disabledButton]}
                onPress={saveAnnouncement}
                disabled={saving}
              >
                {saving ? (
                  <ActivityIndicator color="#071d35" />
                ) : (
                  <Text style={styles.saveButtonText}>
                    {editingAnnouncement
                      ? "Update Announcement"
                      : "Save Announcement"}
                  </Text>
                )}
              </Pressable>
            </ScrollView>
          </View>
        </KeyboardAvoidingView>
      </Modal>
    </View>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: "#f5f0e6",
  },

  header: {
    backgroundColor: "#071d35",
    paddingTop: 55,
    paddingBottom: 20,
    paddingHorizontal: 20,
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
  },

  headerSmall: {
    color: "#d4af37",
    fontSize: 11,
    fontWeight: "800",
    letterSpacing: 1.2,
  },

  headerTitle: {
    color: "#ffffff",
    fontSize: 27,
    fontWeight: "800",
    marginTop: 3,
  },

  backButton: {
    width: 42,
    height: 42,
    borderRadius: 21,
    backgroundColor: "#d4af37",
    justifyContent: "center",
    alignItems: "center",
  },

  backText: {
    fontSize: 27,
    color: "#071d35",
    fontWeight: "700",
  },

  content: {
    flex: 1,
    paddingHorizontal: 16,
    paddingTop: 14,
  },

  summaryRow: {
    flexDirection: "row",
    gap: 7,
    marginBottom: 13,
  },

  summaryCard: {
    flex: 1,
    backgroundColor: "#ffffff",
    borderRadius: 12,
    paddingVertical: 11,
    alignItems: "center",
    borderWidth: 1,
    borderColor: "#e0d6c0",
  },

  summaryNumber: {
    color: "#071d35",
    fontSize: 19,
    fontWeight: "800",
  },

  summaryLabel: {
    color: "#777",
    fontSize: 9,
    marginTop: 2,
    textAlign: "center",
  },

  searchRow: {
    flexDirection: "row",
    gap: 8,
    marginBottom: 10,
  },

  searchInput: {
    flex: 1,
    height: 46,
    backgroundColor: "#ffffff",
    borderRadius: 11,
    borderWidth: 1,
    borderColor: "#ded4c1",
    paddingHorizontal: 14,
    fontSize: 14,
    color: "#071d35",
  },

  searchButton: {
    width: 46,
    height: 46,
    backgroundColor: "#071d35",
    borderRadius: 11,
    justifyContent: "center",
    alignItems: "center",
  },

  searchButtonText: {
    fontSize: 18,
  },

  filterScroll: {
    marginBottom: 14,
  },

  filterContent: {
    gap: 8,
  },

  filterButton: {
    paddingHorizontal: 16,
    paddingVertical: 9,
    borderRadius: 20,
    backgroundColor: "#ffffff",
    borderWidth: 1,
    borderColor: "#d9cdb7",
  },

  filterButtonActive: {
    backgroundColor: "#d4af37",
    borderColor: "#d4af37",
  },

  filterText: {
    color: "#071d35",
    fontSize: 12,
    fontWeight: "700",
  },

  filterTextActive: {
    color: "#071d35",
  },

  listHeader: {
    flexDirection: "row",
    justifyContent: "space-between",
    alignItems: "center",
    marginBottom: 10,
  },

  sectionTitle: {
    color: "#071d35",
    fontSize: 18,
    fontWeight: "800",
  },

  sectionSubtitle: {
    color: "#777",
    fontSize: 11,
    marginTop: 2,
  },

  addButton: {
    backgroundColor: "#d4af37",
    paddingHorizontal: 14,
    paddingVertical: 10,
    borderRadius: 10,
  },

  addButtonText: {
    color: "#071d35",
    fontWeight: "800",
    fontSize: 13,
  },

  listContent: {
    paddingBottom: 30,
  },

  announcementCard: {
    backgroundColor: "#ffffff",
    borderRadius: 15,
    marginBottom: 12,
    padding: 15,
    borderWidth: 1,
    borderColor: "#e0d6c0",
  },

  cardHeader: {
    flexDirection: "row",
  },

  announcementIcon: {
    width: 47,
    height: 47,
    borderRadius: 13,
    backgroundColor: "#071d35",
    justifyContent: "center",
    alignItems: "center",
  },

  announcementIconText: {
    fontSize: 21,
  },

  titleArea: {
    flex: 1,
    marginLeft: 11,
  },

  announcementTitle: {
    color: "#071d35",
    fontSize: 16,
    fontWeight: "800",
    lineHeight: 21,
  },

  badgeRow: {
    flexDirection: "row",
    flexWrap: "wrap",
    gap: 6,
    marginTop: 7,
  },

  audienceBadge: {
    backgroundColor: "#eee6d4",
    paddingHorizontal: 8,
    paddingVertical: 4,
    borderRadius: 10,
  },

  priorityBadge: {
    paddingHorizontal: 8,
    paddingVertical: 4,
    borderRadius: 10,
  },

  normalBadge: {
    backgroundColor: "#e7eee8",
  },

  highBadge: {
    backgroundColor: "#f2dfaa",
  },

  urgentBadge: {
    backgroundColor: "#efd4ce",
  },

  badgeText: {
    color: "#071d35",
    fontSize: 9,
    fontWeight: "800",
  },

  announcementBody: {
    color: "#555",
    fontSize: 13,
    lineHeight: 20,
    marginTop: 14,
  },

  infoBox: {
    marginTop: 13,
    paddingTop: 11,
    borderTopWidth: 1,
    borderTopColor: "#eee7da",
  },

  infoRow: {
    flexDirection: "row",
    justifyContent: "space-between",
    marginBottom: 7,
  },

  infoLabel: {
    color: "#777",
    fontSize: 11,
  },

  infoValue: {
    color: "#071d35",
    fontSize: 11,
    fontWeight: "700",
    maxWidth: "60%",
    textAlign: "right",
  },

  cardActions: {
    flexDirection: "row",
    gap: 9,
    marginTop: 8,
  },

  editButton: {
    flex: 1,
    backgroundColor: "#071d35",
    borderRadius: 9,
    paddingVertical: 10,
    alignItems: "center",
  },

  editButtonText: {
    color: "#ffffff",
    fontSize: 12,
    fontWeight: "800",
  },

  deleteButton: {
    flex: 1,
    backgroundColor: "#f4e8df",
    borderRadius: 9,
    paddingVertical: 10,
    alignItems: "center",
  },

  deleteButtonText: {
    color: "#8b3928",
    fontSize: 12,
    fontWeight: "800",
  },

  loader: {
    flex: 1,
    justifyContent: "center",
    alignItems: "center",
  },

  loaderText: {
    marginTop: 10,
    color: "#777",
  },

  emptyContainer: {
    flexGrow: 1,
  },

  emptyBox: {
    flex: 1,
    justifyContent: "center",
    alignItems: "center",
    paddingHorizontal: 30,
  },

  emptyIcon: {
    fontSize: 45,
  },

  emptyTitle: {
    color: "#071d35",
    fontSize: 18,
    fontWeight: "800",
    marginTop: 10,
  },

  emptyText: {
    color: "#777",
    textAlign: "center",
    marginTop: 7,
    lineHeight: 19,
    textAlignVertical: "center",
  },

  modalOverlay: {
    flex: 1,
    backgroundColor: "rgba(0,0,0,0.55)",
    justifyContent: "flex-end",
  },

  modalBox: {
    backgroundColor: "#f5f0e6",
    borderTopLeftRadius: 24,
    borderTopRightRadius: 24,
    maxHeight: "94%",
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
    fontSize: 21,
    fontWeight: "800",
  },

  modalSubtitle: {
    color: "#777",
    fontSize: 11,
    marginTop: 3,
  },

  closeButton: {
    color: "#071d35",
    fontSize: 22,
    fontWeight: "800",
  },

  inputLabel: {
    color: "#071d35",
    fontSize: 12,
    fontWeight: "800",
    marginBottom: 7,
    marginTop: 7,
  },

  input: {
    backgroundColor: "#ffffff",
    borderWidth: 1,
    borderColor: "#d9cdb7",
    borderRadius: 11,
    minHeight: 46,
    paddingHorizontal: 13,
    color: "#071d35",
    fontSize: 14,
  },

  messageInput: {
    height: 110,
    paddingTop: 13,
  },

  optionWrap: {
    flexDirection: "row",
    flexWrap: "wrap",
    gap: 8,
    marginBottom: 6,
  },

  optionButton: {
    paddingHorizontal: 13,
    paddingVertical: 10,
    borderRadius: 10,
    backgroundColor: "#ffffff",
    borderWidth: 1,
    borderColor: "#d9cdb7",
  },

  optionButtonActive: {
    backgroundColor: "#d4af37",
    borderColor: "#d4af37",
  },

  optionText: {
    color: "#071d35",
    fontSize: 12,
    fontWeight: "700",
  },

  optionTextActive: {
    color: "#071d35",
  },

  termWrap: {
    gap: 8,
  },

  termButton: {
    backgroundColor: "#ffffff",
    borderWidth: 1,
    borderColor: "#d9cdb7",
    borderRadius: 10,
    padding: 11,
  },

  termButtonActive: {
    backgroundColor: "#d4af37",
    borderColor: "#d4af37",
  },

  termText: {
    color: "#071d35",
    fontSize: 12,
    fontWeight: "700",
  },

  termTextActive: {
    color: "#071d35",
  },

  currentTerm: {
    color: "#6d5720",
    fontSize: 9,
    fontWeight: "800",
    marginTop: 3,
  },

  noTerms: {
    color: "#777",
    fontSize: 12,
    backgroundColor: "#ffffff",
    padding: 12,
    borderRadius: 10,
  },

  saveButton: {
    backgroundColor: "#d4af37",
    borderRadius: 12,
    paddingVertical: 14,
    alignItems: "center",
    marginTop: 20,
    marginBottom: 20,
  },

  saveButtonText: {
    color: "#071d35",
    fontSize: 14,
    fontWeight: "900",
  },

  disabledButton: {
    opacity: 0.6,
  },
});
