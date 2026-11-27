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
    Switch,
    Text,
    TextInput,
    TouchableOpacity,
    View,
} from "react-native";

const API_URL =
  "http://10.32.133.166/school%20communication/mobile_contacts.php";

type Contact = {
  contact_id: number;
  full_name: string;
  contact_type: string;
  phone: string;
  email: string | null;
  class_id: number | null;
  preferred_channel: string;
  language: string;
  is_subscribed: number;
  class_name: string | null;
  stream: string | null;
};

type ClassItem = {
  class_id: number;
  class_name: string;
  stream: string | null;
};

const CONTACT_TYPES = [
  "Parent",
  "Staff",
  "Student",
  "Supplier",
  "Official",
  "Other",
];

const CHANNELS = ["SMS", "Email", "App", "Any"];

export default function ContactsScreen() {
  const router = useRouter();

  const [contacts, setContacts] = useState<Contact[]>([]);
  const [classes, setClasses] = useState<ClassItem[]>([]);

  const [counts, setCounts] = useState({
    total: 0,
    parents: 0,
    staff: 0,
    students: 0,
    suppliers: 0,
    officials: 0,
    other: 0,
  });

  const [search, setSearch] = useState("");
  const [contactType, setContactType] = useState("");

  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  // ADD CONTACT
  const [showAddModal, setShowAddModal] = useState(false);
  const [saving, setSaving] = useState(false);

  // FORM
  const [fullName, setFullName] = useState("");
  const [selectedType, setSelectedType] = useState("Parent");
  const [phone, setPhone] = useState("");
  const [email, setEmail] = useState("");
  const [selectedClassId, setSelectedClassId] = useState<number | null>(null);
  const [preferredChannel, setPreferredChannel] = useState("SMS");
  const [isSubscribed, setIsSubscribed] = useState(true);

  const loadContacts = async (
    currentSearch = search,
    currentType = contactType,
  ) => {
    try {
      const response = await fetch(API_URL, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({
          action: "list",
          search: currentSearch,
          contact_type: currentType,
        }),
      });

      const data = await response.json();

      if (data.success) {
        setContacts(data.contacts || []);

        setCounts(
          data.counts || {
            total: 0,
            parents: 0,
            staff: 0,
            students: 0,
            suppliers: 0,
            officials: 0,
            other: 0,
          },
        );

        setClasses(data.classes || []);
      } else {
        Alert.alert("Error", data.message || "Unable to load contacts.");
      }
    } catch (error) {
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
    loadContacts();
  }, [search, contactType]);

  const onRefresh = () => {
    setRefreshing(true);
    loadContacts();
  };

  const resetForm = () => {
    setFullName("");
    setSelectedType("Parent");
    setPhone("");
    setEmail("");
    setSelectedClassId(null);
    setPreferredChannel("SMS");
    setIsSubscribed(true);
  };

  const closeAddModal = () => {
    if (saving) return;

    setShowAddModal(false);
    resetForm();
  };

  const addContact = async () => {
    // VALIDATION
    if (fullName.trim() === "") {
      Alert.alert("Missing Information", "Please enter the full name.");
      return;
    }

    if (phone.trim() === "") {
      Alert.alert("Missing Information", "Please enter the phone number.");
      return;
    }

    setSaving(true);

    try {
      const requestData = {
        action: "add",
        full_name: fullName.trim(),
        contact_type: selectedType,
        phone: phone.trim(),
        email: email.trim(),
        class_id: selectedClassId,
        preferred_channel: preferredChannel,
        is_subscribed: isSubscribed ? 1 : 0,
      };

      console.log("Sending contact:", requestData);

      const response = await fetch(API_URL, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify(requestData),
      });

      const responseText = await response.text();

      console.log("Server response:", responseText);

      let data;

      try {
        data = JSON.parse(responseText);
      } catch (error) {
        Alert.alert(
          "Server Error",
          "The server returned an invalid response.\n\n" +
            responseText.substring(0, 300),
        );

        setSaving(false);
        return;
      }

      if (data.success) {
        setShowAddModal(false);
        resetForm();

        Alert.alert(
          "Contact Added",
          "The contact has been successfully added to the school communication system.",
          [
            {
              text: "OK",
              onPress: () => {
                loadContacts();
              },
            },
          ],
        );
      } else {
        Alert.alert(
          "Unable to Add Contact",
          data.message || "The server could not add this contact.",
        );
      }
    } catch (error) {
      console.log("Add contact error:", error);

      Alert.alert(
        "Connection Error",
        "The app could not connect to the school server.\n\n" +
          "Please make sure XAMPP Apache and MySQL are running and your phone is connected to the same network as the computer.",
      );
    } finally {
      setSaving(false);
    }
  };

  const toggleSubscription = async (contactId: number) => {
    try {
      const response = await fetch(API_URL, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({
          action: "toggle_subscription",
          contact_id: contactId,
        }),
      });

      const data = await response.json();

      if (data.success) {
        loadContacts();
      } else {
        Alert.alert("Error", data.message || "Unable to update subscription.");
      }
    } catch (error) {
      Alert.alert(
        "Connection Error",
        "Unable to connect to the school server.",
      );
    }
  };

  const deleteContact = (contactId: number, name: string) => {
    Alert.alert("Delete Contact", `Are you sure you want to delete ${name}?`, [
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
                contact_id: contactId,
              }),
            });

            const data = await response.json();

            if (data.success) {
              Alert.alert("Deleted", "Contact deleted successfully.");

              loadContacts();
            } else {
              Alert.alert(
                "Unable to Delete",
                data.message || "This contact could not be deleted.",
              );
            }
          } catch (error) {
            Alert.alert(
              "Connection Error",
              "Unable to connect to the school server.",
            );
          }
        },
      },
    ]);
  };

  const getTypeStyle = (type: string) => {
    switch (type) {
      case "Parent":
        return {
          backgroundColor: "#E8F0FE",
          textColor: "#2457A6",
        };

      case "Staff":
        return {
          backgroundColor: "#E8F7EF",
          textColor: "#197344",
        };

      case "Student":
        return {
          backgroundColor: "#FFF3D9",
          textColor: "#9A6800",
        };

      case "Supplier":
        return {
          backgroundColor: "#F2E9FF",
          textColor: "#7041A8",
        };

      case "Official":
        return {
          backgroundColor: "#FFE8E8",
          textColor: "#A33A3A",
        };

      default:
        return {
          backgroundColor: "#EDEFF2",
          textColor: "#555E68",
        };
    }
  };

  const renderContact = ({ item }: { item: Contact }) => {
    const typeStyle = getTypeStyle(item.contact_type);

    return (
      <View style={styles.contactCard}>
        <View style={styles.contactTop}>
          <View style={styles.avatar}>
            <Text style={styles.avatarText}>
              {item.full_name.charAt(0).toUpperCase()}
            </Text>
          </View>

          <View style={styles.contactMain}>
            <Text style={styles.contactName}>{item.full_name}</Text>

            <View
              style={[
                styles.typeBadge,
                {
                  backgroundColor: typeStyle.backgroundColor,
                },
              ]}
            >
              <Text
                style={[
                  styles.typeText,
                  {
                    color: typeStyle.textColor,
                  },
                ]}
              >
                {item.contact_type}
              </Text>
            </View>
          </View>
        </View>

        <View style={styles.infoArea}>
          <Text style={styles.infoText}>📞 {item.phone}</Text>

          {item.email ? (
            <Text style={styles.infoText}>✉️ {item.email}</Text>
          ) : null}

          {item.class_name ? (
            <Text style={styles.infoText}>
              🎓 {item.class_name}
              {item.stream ? ` - ${item.stream}` : ""}
            </Text>
          ) : (
            <Text style={styles.infoText}>🎓 No class assigned</Text>
          )}

          <Text style={styles.infoText}>
            📢 Channel: {item.preferred_channel}
          </Text>
        </View>

        <View style={styles.contactBottom}>
          <View
            style={[
              styles.subscriptionBadge,
              item.is_subscribed ? styles.subscribed : styles.notSubscribed,
            ]}
          >
            <Text
              style={[
                styles.subscriptionText,
                item.is_subscribed
                  ? styles.subscribedText
                  : styles.notSubscribedText,
              ]}
            >
              {item.is_subscribed ? "✓ Subscribed" : "Not Subscribed"}
            </Text>
          </View>

          <View style={styles.actionRow}>
            <TouchableOpacity
              style={styles.subscribeButton}
              onPress={() => toggleSubscription(item.contact_id)}
            >
              <Text style={styles.subscribeButtonText}>
                {item.is_subscribed ? "Unsubscribe" : "Subscribe"}
              </Text>
            </TouchableOpacity>

            <TouchableOpacity
              style={styles.deleteButton}
              onPress={() => deleteContact(item.contact_id, item.full_name)}
            >
              <Text style={styles.deleteButtonText}>Delete</Text>
            </TouchableOpacity>
          </View>
        </View>
      </View>
    );
  };

  return (
    <View style={styles.container}>
      {/* HEADER */}

      <View style={styles.header}>
        <TouchableOpacity
          style={styles.backButton}
          onPress={() => router.replace("/dashboard")}
        >
          <Text style={styles.backText}>‹</Text>
        </TouchableOpacity>

        <View style={styles.headerTextContainer}>
          <Text style={styles.headerTitle}>Contacts</Text>

          <Text style={styles.headerSubtitle}>
            School communication contacts
          </Text>
        </View>

        <View style={styles.headerBadge}>
          <Text style={styles.headerBadgeText}>{counts.total}</Text>
        </View>
      </View>

      {/* CONTACT LIST */}

      <FlatList
        data={contacts}
        keyExtractor={(item) => String(item.contact_id)}
        renderItem={renderContact}
        contentContainerStyle={styles.listContent}
        refreshControl={
          <RefreshControl
            refreshing={refreshing}
            onRefresh={onRefresh}
            tintColor="#D4A72C"
          />
        }
        ListHeaderComponent={
          <>
            {/* SUMMARY */}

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
                <Text style={styles.summaryNumber}>{counts.staff}</Text>

                <Text style={styles.summaryLabel}>Staff</Text>
              </View>

              <View style={styles.summaryCard}>
                <Text style={styles.summaryNumber}>{counts.students}</Text>

                <Text style={styles.summaryLabel}>Students</Text>
              </View>
            </View>

            {/* SEARCH */}

            <View style={styles.searchBox}>
              <Text style={styles.searchIcon}>⌕</Text>

              <TextInput
                style={styles.searchInput}
                placeholder="Search name, phone or email..."
                placeholderTextColor="#8994A3"
                value={search}
                onChangeText={setSearch}
              />

              {search.length > 0 && (
                <TouchableOpacity onPress={() => setSearch("")}>
                  <Text style={styles.clearSearch}>✕</Text>
                </TouchableOpacity>
              )}
            </View>

            {/* FILTERS */}

            <ScrollView
              horizontal
              showsHorizontalScrollIndicator={false}
              style={styles.filterScroll}
              contentContainerStyle={styles.filterContent}
            >
              <FilterChip
                title="All"
                active={contactType === ""}
                onPress={() => setContactType("")}
              />

              {CONTACT_TYPES.map((type) => (
                <FilterChip
                  key={type}
                  title={type}
                  active={contactType === type}
                  onPress={() => setContactType(type)}
                />
              ))}
            </ScrollView>

            {/* ADD BUTTON */}

            <TouchableOpacity
              style={styles.addButton}
              onPress={() => setShowAddModal(true)}
              activeOpacity={0.85}
            >
              <Text style={styles.addIcon}>＋</Text>

              <View>
                <Text style={styles.addButtonTitle}>Add Contact</Text>

                <Text style={styles.addButtonSubtitle}>
                  Register a new communication contact
                </Text>
              </View>
            </TouchableOpacity>

            <Text style={styles.sectionTitle}>
              {contactType || "All Contacts"}
            </Text>
          </>
        }
        ListEmptyComponent={
          loading ? (
            <View style={styles.emptyContainer}>
              <ActivityIndicator size="large" color="#D4A72C" />

              <Text style={styles.emptyText}>Loading contacts...</Text>
            </View>
          ) : (
            <View style={styles.emptyContainer}>
              <Text style={styles.emptyIcon}>👥</Text>

              <Text style={styles.emptyTitle}>No Contacts Found</Text>

              <Text style={styles.emptyText}>
                Try changing your search or filter.
              </Text>
            </View>
          )
        }
      />

      {/* ADD CONTACT MODAL */}

      <Modal
        visible={showAddModal}
        animationType="slide"
        transparent
        onRequestClose={closeAddModal}
      >
        <KeyboardAvoidingView
          style={styles.modalOverlay}
          behavior={Platform.OS === "ios" ? "padding" : undefined}
        >
          <View style={styles.modalContainer}>
            {/* MODAL HEADER */}

            <View style={styles.modalHeader}>
              <View>
                <Text style={styles.modalTitle}>Add Contact</Text>

                <Text style={styles.modalSubtitle}>
                  Enter the contact details below
                </Text>
              </View>

              <TouchableOpacity
                style={styles.modalClose}
                onPress={closeAddModal}
                disabled={saving}
              >
                <Text style={styles.modalCloseText}>✕</Text>
              </TouchableOpacity>
            </View>

            {/* FORM */}

            <ScrollView
              style={styles.formScroll}
              contentContainerStyle={styles.formContent}
              showsVerticalScrollIndicator={false}
              keyboardShouldPersistTaps="handled"
              nestedScrollEnabled
            >
              {/* FULL NAME */}

              <Text style={styles.fieldLabel}>Full Name *</Text>

              <TextInput
                style={styles.input}
                placeholder="Enter full name"
                placeholderTextColor="#9AA4B2"
                value={fullName}
                onChangeText={setFullName}
              />

              {/* CONTACT TYPE */}

              <Text style={styles.fieldLabel}>Contact Type *</Text>

              <View style={styles.selectionContainer}>
                {CONTACT_TYPES.map((type) => (
                  <Pressable
                    key={type}
                    onPress={() => setSelectedType(type)}
                    style={[
                      styles.selectionButton,
                      selectedType === type && styles.selectionButtonActive,
                    ]}
                  >
                    <Text
                      style={[
                        styles.selectionText,
                        selectedType === type && styles.selectionTextActive,
                      ]}
                    >
                      {type}
                    </Text>
                  </Pressable>
                ))}
              </View>

              {/* PHONE */}

              <Text style={styles.fieldLabel}>Phone Number *</Text>

              <TextInput
                style={styles.input}
                placeholder="e.g. 0772 123456"
                placeholderTextColor="#9AA4B2"
                value={phone}
                onChangeText={setPhone}
                keyboardType="phone-pad"
              />

              {/* EMAIL */}

              <Text style={styles.fieldLabel}>Email Address</Text>

              <TextInput
                style={styles.input}
                placeholder="Enter email address (optional)"
                placeholderTextColor="#9AA4B2"
                value={email}
                onChangeText={setEmail}
                keyboardType="email-address"
                autoCapitalize="none"
              />

              {/* CLASS */}

              <Text style={styles.fieldLabel}>Class</Text>

              <View style={styles.selectionContainer}>
                <Pressable
                  onPress={() => setSelectedClassId(null)}
                  style={[
                    styles.selectionButton,
                    selectedClassId === null && styles.selectionButtonActive,
                  ]}
                >
                  <Text
                    style={[
                      styles.selectionText,
                      selectedClassId === null && styles.selectionTextActive,
                    ]}
                  >
                    No Class
                  </Text>
                </Pressable>

                {classes.map((item) => (
                  <Pressable
                    key={item.class_id}
                    onPress={() => setSelectedClassId(item.class_id)}
                    style={[
                      styles.selectionButton,
                      selectedClassId === item.class_id &&
                        styles.selectionButtonActive,
                    ]}
                  >
                    <Text
                      style={[
                        styles.selectionText,
                        selectedClassId === item.class_id &&
                          styles.selectionTextActive,
                      ]}
                    >
                      {item.class_name}
                      {item.stream ? ` - ${item.stream}` : ""}
                    </Text>
                  </Pressable>
                ))}
              </View>

              {/* PREFERRED CHANNEL */}

              <Text style={styles.fieldLabel}>Preferred Channel</Text>

              <View style={styles.channelContainer}>
                {CHANNELS.map((channel) => (
                  <Pressable
                    key={channel}
                    onPress={() => setPreferredChannel(channel)}
                    style={[
                      styles.channelButton,
                      preferredChannel === channel &&
                        styles.channelButtonActive,
                    ]}
                  >
                    <Text
                      style={[
                        styles.channelButtonText,
                        preferredChannel === channel &&
                          styles.channelButtonTextActive,
                      ]}
                    >
                      {channel}
                    </Text>
                  </Pressable>
                ))}
              </View>

              {/* SUBSCRIPTION */}

              <View style={styles.subscriptionRow}>
                <View style={styles.subscriptionInfo}>
                  <Text style={styles.subscriptionTitle}>
                    Receive School Communication
                  </Text>

                  <Text style={styles.subscriptionDescription}>
                    Allow this contact to receive school messages.
                  </Text>
                </View>

                <Switch
                  value={isSubscribed}
                  onValueChange={setIsSubscribed}
                  trackColor={{
                    false: "#CBD2DB",
                    true: "#D4A72C",
                  }}
                  thumbColor="#FFFFFF"
                />
              </View>

              {/* LANGUAGE */}

              <View style={styles.autoInfo}>
                <Text style={styles.autoInfoTitle}>Language</Text>

                <Text style={styles.autoInfoValue}>English</Text>
              </View>

              {/* SAVE / CANCEL */}

              <View style={styles.formButtons}>
                <Pressable
                  style={styles.cancelButton}
                  onPress={closeAddModal}
                  disabled={saving}
                >
                  <Text style={styles.cancelButtonText}>Cancel</Text>
                </Pressable>

                <Pressable
                  style={[
                    styles.saveButton,
                    saving && styles.saveButtonDisabled,
                  ]}
                  onPress={addContact}
                  disabled={saving}
                >
                  {saving ? (
                    <>
                      <ActivityIndicator color="#FFFFFF" />

                      <Text style={styles.savingText}>Saving...</Text>
                    </>
                  ) : (
                    <Text style={styles.saveButtonText}>Save Contact</Text>
                  )}
                </Pressable>
              </View>

              <View style={styles.bottomSpace} />
            </ScrollView>
          </View>
        </KeyboardAvoidingView>
      </Modal>
    </View>
  );
}

/* FILTER CHIP */

function FilterChip({
  title,
  active,
  onPress,
}: {
  title: string;
  active: boolean;
  onPress: () => void;
}) {
  return (
    <TouchableOpacity
      style={[styles.filterChip, active && styles.filterChipActive]}
      onPress={onPress}
    >
      <Text
        style={[styles.filterChipText, active && styles.filterChipTextActive]}
      >
        {title}
      </Text>
    </TouchableOpacity>
  );
}

/* STYLES */

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: "#F4F7FB",
  },

  header: {
    backgroundColor: "#071D35",
    paddingTop: 52,
    paddingBottom: 18,
    paddingHorizontal: 18,
    flexDirection: "row",
    alignItems: "center",
  },

  backButton: {
    width: 42,
    height: 42,
    borderRadius: 21,
    backgroundColor: "rgba(255,255,255,0.10)",
    alignItems: "center",
    justifyContent: "center",
    marginRight: 12,
  },

  backText: {
    color: "#FFFFFF",
    fontSize: 32,
    lineHeight: 34,
    marginTop: -3,
  },

  headerTextContainer: {
    flex: 1,
  },

  headerTitle: {
    color: "#FFFFFF",
    fontSize: 22,
    fontWeight: "800",
  },

  headerSubtitle: {
    color: "#C8D2DE",
    fontSize: 12,
    marginTop: 3,
  },

  headerBadge: {
    minWidth: 42,
    height: 42,
    borderRadius: 21,
    backgroundColor: "#D4A72C",
    alignItems: "center",
    justifyContent: "center",
    paddingHorizontal: 10,
  },

  headerBadgeText: {
    color: "#071D35",
    fontWeight: "900",
    fontSize: 15,
  },

  listContent: {
    padding: 16,
    paddingBottom: 40,
  },

  summaryRow: {
    flexDirection: "row",
    gap: 8,
    marginBottom: 14,
  },

  summaryCard: {
    flex: 1,
    backgroundColor: "#FFFFFF",
    borderRadius: 14,
    paddingVertical: 13,
    alignItems: "center",
    borderWidth: 1,
    borderColor: "#E1E7EF",
  },

  summaryNumber: {
    color: "#071D35",
    fontSize: 20,
    fontWeight: "900",
  },

  summaryLabel: {
    color: "#758195",
    fontSize: 11,
    marginTop: 3,
  },

  searchBox: {
    backgroundColor: "#FFFFFF",
    borderWidth: 1,
    borderColor: "#DCE3EC",
    borderRadius: 13,
    height: 50,
    flexDirection: "row",
    alignItems: "center",
    paddingHorizontal: 14,
    marginBottom: 12,
  },

  searchIcon: {
    fontSize: 25,
    color: "#68778A",
    marginRight: 8,
  },

  searchInput: {
    flex: 1,
    fontSize: 14,
    color: "#172B3A",
  },

  clearSearch: {
    fontSize: 16,
    color: "#788597",
    padding: 5,
  },

  filterScroll: {
    marginBottom: 14,
  },

  filterContent: {
    gap: 8,
  },

  filterChip: {
    backgroundColor: "#FFFFFF",
    borderWidth: 1,
    borderColor: "#DCE3EC",
    borderRadius: 20,
    paddingHorizontal: 15,
    paddingVertical: 9,
  },

  filterChipActive: {
    backgroundColor: "#D4A72C",
    borderColor: "#D4A72C",
  },

  filterChipText: {
    color: "#586678",
    fontSize: 12,
    fontWeight: "700",
  },

  filterChipTextActive: {
    color: "#071D35",
  },

  addButton: {
    backgroundColor: "#102A43",
    borderRadius: 15,
    padding: 16,
    flexDirection: "row",
    alignItems: "center",
    marginBottom: 18,
    borderWidth: 1,
    borderColor: "#D4A72C",
  },

  addIcon: {
    width: 44,
    height: 44,
    borderRadius: 12,
    backgroundColor: "#D4A72C",
    color: "#071D35",
    fontSize: 28,
    textAlign: "center",
    lineHeight: 43,
    marginRight: 13,
    fontWeight: "800",
  },

  addButtonTitle: {
    color: "#FFFFFF",
    fontSize: 16,
    fontWeight: "800",
  },

  addButtonSubtitle: {
    color: "#B9C6D4",
    fontSize: 11,
    marginTop: 3,
  },

  sectionTitle: {
    color: "#071D35",
    fontSize: 17,
    fontWeight: "900",
    marginBottom: 10,
  },

  contactCard: {
    backgroundColor: "#FFFFFF",
    borderRadius: 16,
    padding: 16,
    marginBottom: 12,
    borderWidth: 1,
    borderColor: "#E0E6EE",
    shadowOpacity: 0.04,
    shadowRadius: 5,
    elevation: 2,
  },

  contactTop: {
    flexDirection: "row",
    alignItems: "center",
  },

  avatar: {
    width: 48,
    height: 48,
    borderRadius: 24,
    backgroundColor: "#D4A72C",
    alignItems: "center",
    justifyContent: "center",
    marginRight: 12,
  },

  avatarText: {
    color: "#071D35",
    fontSize: 20,
    fontWeight: "900",
  },

  contactMain: {
    flex: 1,
  },

  contactName: {
    color: "#102A43",
    fontSize: 16,
    fontWeight: "800",
    marginBottom: 5,
  },

  typeBadge: {
    alignSelf: "flex-start",
    paddingHorizontal: 9,
    paddingVertical: 4,
    borderRadius: 8,
  },

  typeText: {
    fontSize: 10,
    fontWeight: "800",
  },

  infoArea: {
    marginTop: 14,
    paddingTop: 12,
    borderTopWidth: 1,
    borderTopColor: "#EEF1F5",
    gap: 7,
  },

  infoText: {
    color: "#536275",
    fontSize: 12,
  },

  contactBottom: {
    marginTop: 14,
    paddingTop: 12,
    borderTopWidth: 1,
    borderTopColor: "#EEF1F5",
  },

  subscriptionBadge: {
    alignSelf: "flex-start",
    borderRadius: 8,
    paddingHorizontal: 9,
    paddingVertical: 5,
    marginBottom: 10,
  },

  subscribed: {
    backgroundColor: "#E8F7EF",
  },

  notSubscribed: {
    backgroundColor: "#F2F3F5",
  },

  subscriptionText: {
    fontSize: 10,
    fontWeight: "800",
  },

  subscribedText: {
    color: "#197344",
  },

  notSubscribedText: {
    color: "#6B7280",
  },

  actionRow: {
    flexDirection: "row",
    gap: 8,
  },

  subscribeButton: {
    flex: 1,
    borderWidth: 1,
    borderColor: "#D4A72C",
    borderRadius: 9,
    paddingVertical: 9,
    alignItems: "center",
  },

  subscribeButtonText: {
    color: "#806000",
    fontSize: 11,
    fontWeight: "800",
  },

  deleteButton: {
    flex: 1,
    backgroundColor: "#FCECEC",
    borderRadius: 9,
    paddingVertical: 9,
    alignItems: "center",
  },

  deleteButtonText: {
    color: "#A33A3A",
    fontSize: 11,
    fontWeight: "800",
  },

  emptyContainer: {
    alignItems: "center",
    paddingVertical: 45,
  },

  emptyIcon: {
    fontSize: 40,
    marginBottom: 10,
  },

  emptyTitle: {
    color: "#102A43",
    fontSize: 17,
    fontWeight: "800",
  },

  emptyText: {
    color: "#7B8794",
    fontSize: 12,
    marginTop: 6,
    textAlign: "center",
  },

  /* MODAL */

  modalOverlay: {
    flex: 1,
    backgroundColor: "rgba(0,0,0,0.55)",
    justifyContent: "flex-end",
  },

  modalContainer: {
    backgroundColor: "#F4F7FB",
    borderTopLeftRadius: 26,
    borderTopRightRadius: 26,
    maxHeight: "94%",
    overflow: "hidden",
  },

  modalHeader: {
    backgroundColor: "#071D35",
    paddingHorizontal: 20,
    paddingTop: 20,
    paddingBottom: 18,
    flexDirection: "row",
    alignItems: "center",
  },

  modalTitle: {
    color: "#FFFFFF",
    fontSize: 20,
    fontWeight: "900",
  },

  modalSubtitle: {
    color: "#B9C6D4",
    fontSize: 11,
    marginTop: 3,
  },

  modalClose: {
    marginLeft: "auto",
    width: 38,
    height: 38,
    borderRadius: 19,
    backgroundColor: "rgba(255,255,255,0.12)",
    alignItems: "center",
    justifyContent: "center",
  },

  modalCloseText: {
    color: "#FFFFFF",
    fontSize: 17,
  },

  formScroll: {
    flexGrow: 0,
  },

  formContent: {
    padding: 20,
    paddingBottom: 30,
  },

  fieldLabel: {
    color: "#102A43",
    fontSize: 13,
    fontWeight: "800",
    marginBottom: 7,
    marginTop: 12,
  },

  input: {
    backgroundColor: "#FFFFFF",
    borderWidth: 1,
    borderColor: "#D9E1EA",
    borderRadius: 11,
    height: 48,
    paddingHorizontal: 13,
    color: "#172B3A",
    fontSize: 14,
  },

  /* NEW SELECTION BUTTONS */

  selectionContainer: {
    flexDirection: "row",
    flexWrap: "wrap",
    gap: 8,
  },

  selectionButton: {
    backgroundColor: "#FFFFFF",
    borderWidth: 1,
    borderColor: "#D6DEE8",
    borderRadius: 10,
    paddingHorizontal: 13,
    paddingVertical: 11,
    minHeight: 42,
    justifyContent: "center",
  },

  selectionButtonActive: {
    backgroundColor: "#D4A72C",
    borderColor: "#D4A72C",
  },

  selectionText: {
    color: "#59697B",
    fontSize: 11,
    fontWeight: "700",
  },

  selectionTextActive: {
    color: "#071D35",
    fontWeight: "900",
  },

  /* CHANNEL */

  channelContainer: {
    flexDirection: "row",
    flexWrap: "wrap",
    gap: 8,
  },

  channelButton: {
    backgroundColor: "#FFFFFF",
    borderWidth: 1,
    borderColor: "#D6DEE8",
    borderRadius: 10,
    paddingHorizontal: 20,
    paddingVertical: 11,
    minWidth: 70,
    alignItems: "center",
  },

  channelButtonActive: {
    backgroundColor: "#D4A72C",
    borderColor: "#D4A72C",
  },

  channelButtonText: {
    color: "#59697B",
    fontSize: 11,
    fontWeight: "700",
  },

  channelButtonTextActive: {
    color: "#071D35",
    fontWeight: "900",
  },

  subscriptionRow: {
    marginTop: 20,
    padding: 14,
    backgroundColor: "#FFFFFF",
    borderRadius: 13,
    borderWidth: 1,
    borderColor: "#E0E6EE",
    flexDirection: "row",
    alignItems: "center",
  },

  subscriptionInfo: {
    flex: 1,
    paddingRight: 10,
  },

  subscriptionTitle: {
    color: "#102A43",
    fontSize: 13,
    fontWeight: "800",
  },

  subscriptionDescription: {
    color: "#7B8794",
    fontSize: 10,
    marginTop: 4,
    lineHeight: 15,
  },

  autoInfo: {
    marginTop: 12,
    padding: 13,
    backgroundColor: "#EEF2F6",
    borderRadius: 11,
    flexDirection: "row",
    justifyContent: "space-between",
  },

  autoInfoTitle: {
    color: "#667587",
    fontSize: 12,
    fontWeight: "700",
  },

  autoInfoValue: {
    color: "#102A43",
    fontSize: 12,
    fontWeight: "800",
  },

  formButtons: {
    flexDirection: "row",
    gap: 10,
    marginTop: 22,
  },

  cancelButton: {
    flex: 1,
    backgroundColor: "#FFFFFF",
    borderWidth: 1,
    borderColor: "#CBD4DF",
    borderRadius: 11,
    paddingVertical: 14,
    alignItems: "center",
    justifyContent: "center",
  },

  cancelButtonText: {
    color: "#536275",
    fontSize: 13,
    fontWeight: "800",
  },

  saveButton: {
    flex: 1.4,
    backgroundColor: "#D4A72C",
    borderRadius: 11,
    paddingVertical: 14,
    alignItems: "center",
    justifyContent: "center",
    flexDirection: "row",
    gap: 8,
  },

  saveButtonDisabled: {
    opacity: 0.7,
  },

  saveButtonText: {
    color: "#071D35",
    fontSize: 13,
    fontWeight: "900",
  },

  savingText: {
    color: "#FFFFFF",
    fontSize: 13,
    fontWeight: "800",
  },

  bottomSpace: {
    height: 20,
  },
});
