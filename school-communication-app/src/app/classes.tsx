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
  "http://10.32.133.166/school%20communication/mobile_classes.php";

type SchoolLevel = "Nursery" | "Primary" | "Secondary";

type ClassItem = {
  class_id: number;
  class_name: string;
  stream: string | null;
  school_level: SchoolLevel;
  class_teacher: string | null;
  capacity: number | null;
  created_at: string;
};

const LEVELS = ["All", "Nursery", "Primary", "Secondary"];

export default function ClassesScreen() {
  const router = useRouter();

  const [classes, setClasses] = useState<ClassItem[]>([]);
  const [counts, setCounts] = useState({
    total: 0,
    nursery: 0,
    primary: 0,
    secondary: 0,
  });

  const [search, setSearch] = useState("");
  const [selectedLevel, setSelectedLevel] = useState("All");

  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  const [modalVisible, setModalVisible] = useState(false);
  const [editingClass, setEditingClass] = useState<ClassItem | null>(null);
  const [saving, setSaving] = useState(false);

  const [className, setClassName] = useState("");
  const [stream, setStream] = useState("");
  const [schoolLevel, setSchoolLevel] = useState<SchoolLevel>("Nursery");
  const [classTeacher, setClassTeacher] = useState("");
  const [capacity, setCapacity] = useState("");

  const loadClasses = async (
    showLoader = true,
    customSearch = search,
    customLevel = selectedLevel,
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
          school_level: customLevel === "All" ? "" : customLevel,
        }),
      });

      const text = await response.text();

      console.log("Classes response:", text);

      const data = JSON.parse(text);

      if (data.success) {
        setClasses(data.classes || []);
        setCounts(
          data.counts || {
            total: 0,
            nursery: 0,
            primary: 0,
            secondary: 0,
          },
        );
      } else {
        Alert.alert("Error", data.message || "Unable to load classes.");
      }
    } catch (error) {
      console.log("Classes error:", error);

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
    loadClasses();
  }, []);

  const handleSearch = () => {
    loadClasses(true, search, selectedLevel);
  };

  const changeLevel = (level: string) => {
    setSelectedLevel(level);
    loadClasses(true, search, level);
  };

  const openAddModal = () => {
    setEditingClass(null);

    setClassName("");
    setStream("");
    setSchoolLevel("Nursery");
    setClassTeacher("");
    setCapacity("");

    setModalVisible(true);
  };

  const openEditModal = (item: ClassItem) => {
    setEditingClass(item);

    setClassName(item.class_name || "");
    setStream(item.stream || "");
    setSchoolLevel(item.school_level);
    setClassTeacher(item.class_teacher || "");
    setCapacity(item.capacity !== null ? String(item.capacity) : "");

    setModalVisible(true);
  };

  const saveClass = async () => {
    if (!className.trim()) {
      Alert.alert("Required", "Please enter the class name.");
      return;
    }

    if (!schoolLevel) {
      Alert.alert("Required", "Please select the school level.");
      return;
    }

    setSaving(true);

    try {
      const body = {
        action: editingClass ? "update" : "add",
        ...(editingClass ? { class_id: editingClass.class_id } : {}),
        class_name: className.trim(),
        stream: stream.trim(),
        school_level: schoolLevel,
        class_teacher: classTeacher.trim(),
        capacity: capacity.trim(),
      };

      console.log("Saving class:", body);

      const response = await fetch(API_URL, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify(body),
      });

      const text = await response.text();

      console.log("Save class response:", text);

      const data = JSON.parse(text);

      if (data.success) {
        setModalVisible(false);

        Alert.alert(
          "Success",
          data.message ||
            (editingClass
              ? "Class updated successfully."
              : "Class added successfully."),
        );

        loadClasses(false);
      } else {
        Alert.alert(
          "Unable to Save",
          data.message || "The class could not be saved.",
        );
      }
    } catch (error) {
      console.log("Save class error:", error);

      Alert.alert(
        "Connection Error",
        "Could not connect to the school server.",
      );
    } finally {
      setSaving(false);
    }
  };

  const deleteClass = (item: ClassItem) => {
    Alert.alert(
      "Delete Class",
      `Are you sure you want to delete ${item.class_name}${
        item.stream ? ` ${item.stream}` : ""
      }?`,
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
                  class_id: item.class_id,
                }),
              });

              const text = await response.text();

              console.log("Delete class response:", text);

              const data = JSON.parse(text);

              if (data.success) {
                Alert.alert("Deleted", data.message);

                loadClasses(false);
              } else {
                Alert.alert(
                  "Cannot Delete",
                  data.message || "The class could not be deleted.",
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
      ],
    );
  };

  const getLevelStyle = (level: SchoolLevel) => {
    if (level === "Nursery") {
      return styles.nurseryBadge;
    }

    if (level === "Primary") {
      return styles.primaryBadge;
    }

    return styles.secondaryBadge;
  };

  const renderClass = ({ item }: { item: ClassItem }) => {
    return (
      <View style={styles.classCard}>
        <View style={styles.cardTop}>
          <View style={styles.classIcon}>
            <Text style={styles.classIconText}>🏫</Text>
          </View>

          <View style={styles.classTitleArea}>
            <Text style={styles.className}>
              {item.class_name}
              {item.stream ? ` - ${item.stream}` : ""}
            </Text>

            <View style={[styles.levelBadge, getLevelStyle(item.school_level)]}>
              <Text style={styles.levelText}>{item.school_level}</Text>
            </View>
          </View>
        </View>

        <View style={styles.details}>
          <View style={styles.detailRow}>
            <Text style={styles.detailLabel}>👩‍🏫 Teacher</Text>

            <Text style={styles.detailValue}>
              {item.class_teacher || "Not assigned"}
            </Text>
          </View>

          <View style={styles.detailRow}>
            <Text style={styles.detailLabel}>👥 Capacity</Text>

            <Text style={styles.detailValue}>
              {item.capacity !== null ? `${item.capacity} students` : "Not set"}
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
            onPress={() => deleteClass(item)}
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

          <Text style={styles.headerTitle}>Classes</Text>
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
            <Text style={styles.summaryNumber}>{counts.nursery}</Text>
            <Text style={styles.summaryLabel}>Nursery</Text>
          </View>

          <View style={styles.summaryCard}>
            <Text style={styles.summaryNumber}>{counts.primary}</Text>
            <Text style={styles.summaryLabel}>Primary</Text>
          </View>

          <View style={styles.summaryCard}>
            <Text style={styles.summaryNumber}>{counts.secondary}</Text>
            <Text style={styles.summaryLabel}>Secondary</Text>
          </View>
        </View>

        <View style={styles.searchRow}>
          <TextInput
            style={styles.searchInput}
            placeholder="Search classes..."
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
          {LEVELS.map((level) => (
            <Pressable
              key={level}
              style={[
                styles.filterButton,
                selectedLevel === level && styles.filterButtonActive,
              ]}
              onPress={() => changeLevel(level)}
            >
              <Text
                style={[
                  styles.filterText,
                  selectedLevel === level && styles.filterTextActive,
                ]}
              >
                {level}
              </Text>
            </Pressable>
          ))}
        </ScrollView>

        <View style={styles.listHeader}>
          <View>
            <Text style={styles.sectionTitle}>School Classes</Text>

            <Text style={styles.sectionSubtitle}>
              Manage classes and class information
            </Text>
          </View>

          <Pressable style={styles.addButton} onPress={openAddModal}>
            <Text style={styles.addButtonText}>+ Add</Text>
          </Pressable>
        </View>

        {loading ? (
          <View style={styles.loader}>
            <ActivityIndicator size="large" color="#d4af37" />

            <Text style={styles.loaderText}>Loading classes...</Text>
          </View>
        ) : (
          <FlatList
            data={classes}
            keyExtractor={(item) => String(item.class_id)}
            renderItem={renderClass}
            showsVerticalScrollIndicator={false}
            contentContainerStyle={
              classes.length === 0 ? styles.emptyContainer : styles.listContent
            }
            refreshControl={
              <RefreshControl
                refreshing={refreshing}
                onRefresh={() => {
                  setRefreshing(true);
                  loadClasses(false);
                }}
                tintColor="#d4af37"
              />
            }
            ListEmptyComponent={
              <View style={styles.emptyBox}>
                <Text style={styles.emptyIcon}>🏫</Text>

                <Text style={styles.emptyTitle}>No Classes Found</Text>

                <Text style={styles.emptyText}>
                  Try changing your search or filter, or add a new class.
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
                  {editingClass ? "Edit Class" : "Add Class"}
                </Text>

                <Text style={styles.modalSubtitle}>
                  Enter the class information below
                </Text>
              </View>

              <Pressable onPress={() => setModalVisible(false)}>
                <Text style={styles.closeButton}>✕</Text>
              </Pressable>
            </View>

            <ScrollView showsVerticalScrollIndicator={false}>
              <Text style={styles.inputLabel}>Class Name *</Text>

              <TextInput
                style={styles.input}
                placeholder="e.g. P.1"
                placeholderTextColor="#999"
                value={className}
                onChangeText={setClassName}
              />

              <Text style={styles.inputLabel}>Stream</Text>

              <TextInput
                style={styles.input}
                placeholder="e.g. East"
                placeholderTextColor="#999"
                value={stream}
                onChangeText={setStream}
              />

              <Text style={styles.inputLabel}>School Level *</Text>

              <View style={styles.optionWrap}>
                {(["Nursery", "Primary", "Secondary"] as SchoolLevel[]).map(
                  (level) => (
                    <Pressable
                      key={level}
                      style={[
                        styles.optionButton,
                        schoolLevel === level && styles.optionButtonActive,
                      ]}
                      onPress={() => setSchoolLevel(level)}
                    >
                      <Text
                        style={[
                          styles.optionText,
                          schoolLevel === level && styles.optionTextActive,
                        ]}
                      >
                        {level}
                      </Text>
                    </Pressable>
                  ),
                )}
              </View>

              <Text style={styles.inputLabel}>Class Teacher</Text>

              <TextInput
                style={styles.input}
                placeholder="e.g. Sarah Namukasa"
                placeholderTextColor="#999"
                value={classTeacher}
                onChangeText={setClassTeacher}
              />

              <Text style={styles.inputLabel}>Capacity</Text>

              <TextInput
                style={styles.input}
                placeholder="e.g. 40"
                placeholderTextColor="#999"
                keyboardType="numeric"
                value={capacity}
                onChangeText={setCapacity}
              />

              <Pressable
                style={[styles.saveButton, saving && styles.disabledButton]}
                onPress={saveClass}
                disabled={saving}
              >
                {saving ? (
                  <ActivityIndicator color="#071d35" />
                ) : (
                  <Text style={styles.saveButtonText}>
                    {editingClass ? "Update Class" : "Save Class"}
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
    fontSize: 20,
    fontWeight: "800",
  },

  summaryLabel: {
    color: "#777",
    fontSize: 10,
    marginTop: 2,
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
    fontSize: 19,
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

  classCard: {
    backgroundColor: "#ffffff",
    borderRadius: 15,
    marginBottom: 12,
    padding: 15,
    borderWidth: 1,
    borderColor: "#e0d6c0",
  },

  cardTop: {
    flexDirection: "row",
    alignItems: "center",
  },

  classIcon: {
    width: 48,
    height: 48,
    borderRadius: 14,
    backgroundColor: "#071d35",
    justifyContent: "center",
    alignItems: "center",
  },

  classIconText: {
    fontSize: 22,
  },

  classTitleArea: {
    flex: 1,
    marginLeft: 12,
  },

  className: {
    color: "#071d35",
    fontSize: 17,
    fontWeight: "800",
    marginBottom: 6,
  },

  levelBadge: {
    alignSelf: "flex-start",
    paddingHorizontal: 9,
    paddingVertical: 4,
    borderRadius: 12,
  },

  nurseryBadge: {
    backgroundColor: "#f0e3b5",
  },

  primaryBadge: {
    backgroundColor: "#dbe7f2",
  },

  secondaryBadge: {
    backgroundColor: "#e5ddd2",
  },

  levelText: {
    color: "#071d35",
    fontSize: 10,
    fontWeight: "800",
  },

  details: {
    marginTop: 14,
    paddingTop: 12,
    borderTopWidth: 1,
    borderTopColor: "#eee7da",
  },

  detailRow: {
    flexDirection: "row",
    justifyContent: "space-between",
    marginBottom: 8,
  },

  detailLabel: {
    color: "#777",
    fontSize: 12,
  },

  detailValue: {
    color: "#071d35",
    fontSize: 12,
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
    fontSize: 22,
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
    height: 46,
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
