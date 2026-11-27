import { useLocalSearchParams, useRouter } from "expo-router";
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
  "http://10.32.133.166/school%20communication/mobile_campaigns.php";

type Campaign = {
  campaign_id: number;
  campaign_name: string;
  template_id: number | null;
  group_id: number | null;
  channel: string | null;
  scheduled_time: string;
  status: string;
  total_recipients: number;
  created_by: number;
  created_at: string;
  updated_at: string;
  created_by_name: string | null;
};

const CHANNELS = ["All", "SMS", "Email"];

const STATUSES = ["All", "Draft", "Scheduled", "Sent", "Cancelled"];

export default function CampaignsScreen() {
  const router = useRouter();

  const params = useLocalSearchParams<{
    user_id?: string;
  }>();

  const userId = Number(params.user_id || 0);

  const [campaigns, setCampaigns] = useState<Campaign[]>([]);

  const [counts, setCounts] = useState({
    total: 0,
    scheduled: 0,
    sent: 0,
    draft: 0,
    cancelled: 0,
    sms: 0,
    email: 0,
  });

  const [search, setSearch] = useState("");
  const [selectedChannel, setSelectedChannel] = useState("All");

  const [selectedStatus, setSelectedStatus] = useState("All");

  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  const [modalVisible, setModalVisible] = useState(false);

  const [editingCampaign, setEditingCampaign] = useState<Campaign | null>(null);

  const [saving, setSaving] = useState(false);

  const [campaignName, setCampaignName] = useState("");

  const [channel, setChannel] = useState("SMS");

  const [scheduledTime, setScheduledTime] = useState("");

  const [status, setStatus] = useState("Draft");

  const [totalRecipients, setTotalRecipients] = useState("0");

  const loadCampaigns = async (
    showLoader = true,
    customSearch = search,
    customChannel = selectedChannel,
    customStatus = selectedStatus,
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
          channel: customChannel === "All" ? "" : customChannel,
          status: customStatus === "All" ? "" : customStatus,
        }),
      });

      const text = await response.text();

      console.log("Campaigns response:", text);

      const data = JSON.parse(text);

      if (data.success) {
        setCampaigns(data.campaigns || []);

        setCounts(
          data.counts || {
            total: 0,
            scheduled: 0,
            sent: 0,
            draft: 0,
            cancelled: 0,
            sms: 0,
            email: 0,
          },
        );
      } else {
        Alert.alert("Error", data.message || "Unable to load campaigns.");
      }
    } catch (error) {
      console.log("Campaigns error:", error);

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
    loadCampaigns();
  }, []);

  const handleSearch = () => {
    loadCampaigns(true, search, selectedChannel, selectedStatus);
  };

  const changeChannel = (value: string) => {
    setSelectedChannel(value);

    loadCampaigns(true, search, value, selectedStatus);
  };

  const changeStatus = (value: string) => {
    setSelectedStatus(value);

    loadCampaigns(true, search, selectedChannel, value);
  };

  const openAddModal = () => {
    setEditingCampaign(null);

    setCampaignName("");
    setChannel("SMS");
    setStatus("Draft");
    setTotalRecipients("0");

    const now = new Date();

    const date = now.toISOString().substring(0, 10);

    const time = now.toTimeString().substring(0, 5);

    setScheduledTime(`${date} ${time}:00`);

    setModalVisible(true);
  };

  const openEditModal = (item: Campaign) => {
    setEditingCampaign(item);

    setCampaignName(item.campaign_name || "");

    setChannel(item.channel || "SMS");

    setStatus(item.status || "Draft");

    setScheduledTime(item.scheduled_time || "");

    setTotalRecipients(String(item.total_recipients || 0));

    setModalVisible(true);
  };

  const saveCampaign = async () => {
    if (!campaignName.trim()) {
      Alert.alert("Required", "Please enter the campaign name.");
      return;
    }

    if (!channel) {
      Alert.alert("Required", "Please select a channel.");
      return;
    }

    if (!scheduledTime.trim()) {
      Alert.alert("Required", "Please enter the scheduled time.");
      return;
    }

    if (!editingCampaign && userId <= 0) {
      Alert.alert(
        "Login Required",
        "The current user account could not be identified.",
      );
      return;
    }

    setSaving(true);

    try {
      const requestBody = {
        action: editingCampaign ? "update" : "add",

        ...(editingCampaign
          ? {
              campaign_id: editingCampaign.campaign_id,
            }
          : {}),

        campaign_name: campaignName.trim(),

        template_id: null,

        group_id: null,

        channel,

        scheduled_time: scheduledTime.trim(),

        status,

        total_recipients: totalRecipients.trim() || "0",

        created_by: userId,
      };

      console.log("Saving campaign:", requestBody);

      const response = await fetch(API_URL, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify(requestBody),
      });

      const text = await response.text();

      console.log("Save campaign response:", text);

      const data = JSON.parse(text);

      if (data.success) {
        setModalVisible(false);

        Alert.alert("Success", data.message || "Campaign saved successfully.");

        loadCampaigns(false);
      } else {
        Alert.alert(
          "Unable to Save",
          data.message || "The campaign could not be saved.",
        );
      }
    } catch (error) {
      console.log("Save campaign error:", error);

      Alert.alert(
        "Connection Error",
        "Could not connect to the school server.",
      );
    } finally {
      setSaving(false);
    }
  };

  const deleteCampaign = (item: Campaign) => {
    Alert.alert("Delete Campaign", `Delete "${item.campaign_name}"?`, [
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
                campaign_id: item.campaign_id,
              }),
            });

            const text = await response.text();

            const data = JSON.parse(text);

            if (data.success) {
              Alert.alert("Deleted", data.message);

              loadCampaigns(false);
            } else {
              Alert.alert(
                "Cannot Delete",
                data.message || "The campaign could not be deleted.",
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

  const getStatusStyle = (value: string) => {
    if (value === "Scheduled") {
      return styles.scheduledBadge;
    }

    if (value === "Sent") {
      return styles.sentBadge;
    }

    if (value === "Cancelled") {
      return styles.cancelledBadge;
    }

    return styles.draftBadge;
  };

  const renderCampaign = ({ item }: { item: Campaign }) => {
    return (
      <View style={styles.campaignCard}>
        <View style={styles.cardHeader}>
          <View style={styles.campaignIcon}>
            <Text style={styles.campaignIconText}>📣</Text>
          </View>

          <View style={styles.titleArea}>
            <Text style={styles.campaignTitle}>{item.campaign_name}</Text>

            <View style={styles.badgeRow}>
              <View style={styles.channelBadge}>
                <Text style={styles.badgeText}>
                  {item.channel || "Not set"}
                </Text>
              </View>

              <View style={[styles.statusBadge, getStatusStyle(item.status)]}>
                <Text style={styles.badgeText}>{item.status}</Text>
              </View>
            </View>
          </View>
        </View>

        <View style={styles.infoBox}>
          <View style={styles.infoRow}>
            <Text style={styles.infoLabel}>👥 Recipients</Text>

            <Text style={styles.infoValue}>{item.total_recipients}</Text>
          </View>

          <View style={styles.infoRow}>
            <Text style={styles.infoLabel}>🕒 Scheduled</Text>

            <Text style={styles.infoValue}>{item.scheduled_time}</Text>
          </View>

          <View style={styles.infoRow}>
            <Text style={styles.infoLabel}>👤 Created by</Text>

            <Text style={styles.infoValue}>
              {item.created_by_name || "Administrator"}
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
            onPress={() => deleteCampaign(item)}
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

          <Text style={styles.headerTitle}>Campaigns</Text>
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
            <Text style={styles.summaryNumber}>{counts.scheduled}</Text>

            <Text style={styles.summaryLabel}>Scheduled</Text>
          </View>

          <View style={styles.summaryCard}>
            <Text style={styles.summaryNumber}>{counts.sent}</Text>

            <Text style={styles.summaryLabel}>Sent</Text>
          </View>

          <View style={styles.summaryCard}>
            <Text style={styles.summaryNumber}>{counts.draft}</Text>

            <Text style={styles.summaryLabel}>Drafts</Text>
          </View>
        </View>

        <View style={styles.searchRow}>
          <TextInput
            style={styles.searchInput}
            placeholder="Search campaigns..."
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
          {CHANNELS.map((value) => (
            <Pressable
              key={value}
              style={[
                styles.filterButton,
                selectedChannel === value && styles.filterButtonActive,
              ]}
              onPress={() => changeChannel(value)}
            >
              <Text
                style={[
                  styles.filterText,
                  selectedChannel === value && styles.filterTextActive,
                ]}
              >
                {value}
              </Text>
            </Pressable>
          ))}
        </ScrollView>

        <ScrollView
          horizontal
          showsHorizontalScrollIndicator={false}
          style={styles.filterScroll}
          contentContainerStyle={styles.filterContent}
        >
          {STATUSES.map((value) => (
            <Pressable
              key={value}
              style={[
                styles.filterButton,
                selectedStatus === value && styles.filterButtonActive,
              ]}
              onPress={() => changeStatus(value)}
            >
              <Text
                style={[
                  styles.filterText,
                  selectedStatus === value && styles.filterTextActive,
                ]}
              >
                {value}
              </Text>
            </Pressable>
          ))}
        </ScrollView>

        <View style={styles.listHeader}>
          <View>
            <Text style={styles.sectionTitle}>Communication Campaigns</Text>

            <Text style={styles.sectionSubtitle}>
              Plan and manage school campaigns
            </Text>
          </View>

          <Pressable style={styles.addButton} onPress={openAddModal}>
            <Text style={styles.addButtonText}>+ Add</Text>
          </Pressable>
        </View>

        {loading ? (
          <View style={styles.loader}>
            <ActivityIndicator size="large" color="#d4af37" />

            <Text style={styles.loaderText}>Loading campaigns...</Text>
          </View>
        ) : (
          <FlatList
            data={campaigns}
            keyExtractor={(item) => String(item.campaign_id)}
            renderItem={renderCampaign}
            showsVerticalScrollIndicator={false}
            contentContainerStyle={
              campaigns.length === 0
                ? styles.emptyContainer
                : styles.listContent
            }
            refreshControl={
              <RefreshControl
                refreshing={refreshing}
                onRefresh={() => {
                  setRefreshing(true);
                  loadCampaigns(false);
                }}
                tintColor="#d4af37"
              />
            }
            ListEmptyComponent={
              <View style={styles.emptyBox}>
                <Text style={styles.emptyIcon}>📣</Text>

                <Text style={styles.emptyTitle}>No Campaigns Found</Text>

                <Text style={styles.emptyText}>
                  Try changing your search or filters, or create a campaign.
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
                  {editingCampaign ? "Edit Campaign" : "New Campaign"}
                </Text>

                <Text style={styles.modalSubtitle}>
                  Create a school communication campaign
                </Text>
              </View>

              <Pressable onPress={() => setModalVisible(false)}>
                <Text style={styles.closeButton}>✕</Text>
              </Pressable>
            </View>

            <ScrollView showsVerticalScrollIndicator={false}>
              <Text style={styles.inputLabel}>Campaign Name *</Text>

              <TextInput
                style={styles.input}
                placeholder="e.g. September Fees Reminder"
                placeholderTextColor="#999"
                value={campaignName}
                onChangeText={setCampaignName}
              />

              <Text style={styles.inputLabel}>Communication Channel *</Text>

              <View style={styles.optionWrap}>
                {["SMS", "Email"].map((value) => (
                  <Pressable
                    key={value}
                    style={[
                      styles.optionButton,
                      channel === value && styles.optionButtonActive,
                    ]}
                    onPress={() => setChannel(value)}
                  >
                    <Text
                      style={[
                        styles.optionText,
                        channel === value && styles.optionTextActive,
                      ]}
                    >
                      {value}
                    </Text>
                  </Pressable>
                ))}
              </View>

              <Text style={styles.inputLabel}>Scheduled Time *</Text>

              <TextInput
                style={styles.input}
                placeholder="YYYY-MM-DD HH:MM:SS"
                placeholderTextColor="#999"
                value={scheduledTime}
                onChangeText={setScheduledTime}
              />

              <Text style={styles.inputHint}>Example: 2026-10-10 09:00:00</Text>

              <Text style={styles.inputLabel}>Status</Text>

              <View style={styles.optionWrap}>
                {["Draft", "Scheduled", "Sent", "Cancelled"].map((value) => (
                  <Pressable
                    key={value}
                    style={[
                      styles.optionButton,
                      status === value && styles.optionButtonActive,
                    ]}
                    onPress={() => setStatus(value)}
                  >
                    <Text
                      style={[
                        styles.optionText,
                        status === value && styles.optionTextActive,
                      ]}
                    >
                      {value}
                    </Text>
                  </Pressable>
                ))}
              </View>

              <Text style={styles.inputLabel}>Total Recipients</Text>

              <TextInput
                style={styles.input}
                placeholder="e.g. 126"
                placeholderTextColor="#999"
                keyboardType="numeric"
                value={totalRecipients}
                onChangeText={setTotalRecipients}
              />

              <Pressable
                style={[styles.saveButton, saving && styles.disabledButton]}
                onPress={saveCampaign}
                disabled={saving}
              >
                {saving ? (
                  <ActivityIndicator color="#071d35" />
                ) : (
                  <Text style={styles.saveButtonText}>
                    {editingCampaign ? "Update Campaign" : "Save Campaign"}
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
    fontSize: 28,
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
    marginBottom: 12,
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
  },

  searchRow: {
    flexDirection: "row",
    gap: 8,
    marginBottom: 9,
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
    marginBottom: 7,
  },

  filterContent: {
    gap: 8,
  },

  filterButton: {
    paddingHorizontal: 15,
    paddingVertical: 8,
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
    fontSize: 11,
    fontWeight: "700",
  },

  filterTextActive: {
    color: "#071d35",
  },

  listHeader: {
    flexDirection: "row",
    justifyContent: "space-between",
    alignItems: "center",
    marginTop: 5,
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

  campaignCard: {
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

  campaignIcon: {
    width: 47,
    height: 47,
    borderRadius: 13,
    backgroundColor: "#071d35",
    justifyContent: "center",
    alignItems: "center",
  },

  campaignIconText: {
    fontSize: 21,
  },

  titleArea: {
    flex: 1,
    marginLeft: 11,
  },

  campaignTitle: {
    color: "#071d35",
    fontSize: 16,
    fontWeight: "800",
  },

  badgeRow: {
    flexDirection: "row",
    gap: 6,
    marginTop: 7,
  },

  channelBadge: {
    backgroundColor: "#eee6d4",
    paddingHorizontal: 8,
    paddingVertical: 4,
    borderRadius: 10,
  },

  statusBadge: {
    paddingHorizontal: 8,
    paddingVertical: 4,
    borderRadius: 10,
  },

  draftBadge: {
    backgroundColor: "#e8e3d8",
  },

  scheduledBadge: {
    backgroundColor: "#f2dfaa",
  },

  sentBadge: {
    backgroundColor: "#dce9df",
  },

  cancelledBadge: {
    backgroundColor: "#efd4ce",
  },

  badgeText: {
    color: "#071d35",
    fontSize: 9,
    fontWeight: "800",
  },

  infoBox: {
    marginTop: 14,
    paddingTop: 12,
    borderTopWidth: 1,
    borderTopColor: "#eee7da",
  },

  infoRow: {
    flexDirection: "row",
    justifyContent: "space-between",
    marginBottom: 8,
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
    marginTop: 6,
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
    maxHeight: "92%",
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

  inputHint: {
    color: "#888",
    fontSize: 10,
    marginTop: 4,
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
